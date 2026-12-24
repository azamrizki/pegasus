<?php

namespace Modules\Auth\Services;

use App\Models\Operator;
use App\Services\ActivityLogService;
use App\Services\ImpersonationService;
use App\Support\AuthThrottle;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Actions\CountLoginAttempt;
use Modules\Auth\Actions\FindOperatorByUsername;
use Modules\Auth\Actions\MarkOperatorOffline;
use Modules\Auth\Actions\RecordCompletedLogin;
use Modules\Auth\Actions\RehashOperatorPassword;

/**
 * Signing in with a username and password, signing out, and the passcode gate.
 *
 * Throttling runs here rather than as route middleware: the forms use Precognition, and its
 * validation-only requests never reach the service, so they do not use up the allowance.
 * Refusals are thrown as validation errors, which Laravel turns into a redirect back.
 */
final readonly class AuthService
{
    /** Session key holding the id of the operator who passed the password step and owes a 2FA code or PIN. */
    public const CHALLENGE_OPERATOR = '2fa:id';

    /** Session key holding the "remember me" choice until the 2FA challenge completes. */
    public const CHALLENGE_REMEMBER = '2fa:remember';

    /** Session flag set once the passcode was entered. */
    public const PASSCODE_PASSED = 'passcode';

    public function __construct(
        private FindOperatorByUsername $findOperatorByUsername,
        private CountLoginAttempt $countLoginAttempt,
        private RehashOperatorPassword $rehashOperatorPassword,
        private RecordCompletedLogin $recordCompletedLogin,
        private MarkOperatorOffline $markOperatorOffline,
        private ActivityLogService $activityLogService,
        private ImpersonationService $impersonationService,
        private AuthFactory $authFactory,
        private Hasher $hasher,
        private ConfigRepository $configRepository,
    ) {}

    /**
     * Check a username and password. In order: refuse a rate-limited username + IP, look the
     * operator up, refuse a blocked one, count the attempt (blocking past the limit, wrong 2FA codes
     * count too), verify the password, refuse an inactive operator. An operator enrolled in 2FA, or
     * with a PIN, is held at the challenge; the counter reset and the session wait for the code, so
     * re-entering the password cannot reset the count and leave 2FA guessing unbounded.
     *
     * @return bool True when the operator is signed in, false when the sign-in waits for the 2FA challenge.
     *
     * @throws ValidationException
     */
    public function attempt(string $username, string $password, bool $remember, Request $request): bool
    {
        $username = Str::lower($username);
        $throttleKey = AuthThrottle::loginKey($username, $request->ip() ?? '');

        AuthThrottle::ensureNotLimited($throttleKey, AuthThrottle::LOGIN_MAX, 'username', function () use ($username): void {
            $operator = $this->findOperatorByUsername
                ->handle($username);

            if ($operator !== null) {
                $this->activityLogService
                    ->loginFailed($operator, 'throttled', $username);
            }
        });

        $operator = $this->findOperatorByUsername
            ->handle($username);

        if ($operator === null) {
            AuthThrottle::hit($throttleKey);

            throw ValidationException::withMessages(['username' => __('auth.not_found')]);
        }

        if ($operator->blocked) {
            AuthThrottle::hit($throttleKey);

            throw $this->refuse($operator, 'blocked', $username, 'username', __('auth.blocked'));
        }

        $attemptsExceeded = $this->countLoginAttempt
            ->handle($operator);

        if ($attemptsExceeded) {
            AuthThrottle::hit($throttleKey);

            throw $this->refuse($operator, 'attempts_exceeded', $username, 'username', __('auth.attempts_exceeded'));
        }

        $passwordMatches = $this->hasher
            ->check($password, $operator->password);

        if (! $passwordMatches) {
            AuthThrottle::hit($throttleKey);

            throw $this->refuse($operator, 'invalid_password', $username, 'password', __('auth.invalid_attempts', ['count' => $operator->login_attempt]));
        }

        $this->rehashOperatorPassword
            ->handle($operator, $password);

        AuthThrottle::clear($throttleKey);

        if (! $operator->active || $operator->trashed()) {
            throw $this->refuse($operator, 'inactive', $username, 'username', __('auth.inactive'));
        }

        if ($operator->totp_confirmed_at !== null || $operator->pin !== null) {
            $request->session()->put(self::CHALLENGE_OPERATOR, $operator->id);
            $request->session()->put(self::CHALLENGE_REMEMBER, $remember);

            return false;
        }

        $this->completeLogin($operator, $remember, $request);

        return true;
    }

    /**
     * Finish a sign-in that passed every step: reset the counter, open the session (the `login`
     * audit row is written by the Login event) and rotate the session id.
     */
    public function completeLogin(Operator $operator, bool $remember, Request $request): void
    {
        $this->recordCompletedLogin
            ->handle($operator);

        $this->authFactory
            ->guard('web')
            ->login($operator, $remember);

        $request->session()->regenerate();
    }

    /**
     * Sign the current operator out: mark them offline, end the session and rotate the CSRF token. A
     * superadmin signed in as another operator ends the impersonation first and is then signed out
     * itself, so signing out never leaves a session behind.
     */
    public function logout(Request $request): void
    {
        $this->impersonationService
            ->leave($request, ImpersonationService::REASON_LOGOUT);

        $operator = $request->user();

        if ($operator instanceof Operator) {
            $this->markOperatorOffline
                ->handle($operator);
        }

        $this->authFactory
            ->guard('web')
            ->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * Check the passcode against `auth.passcode`, rate-limited per IP. Without a configured
     * passcode every attempt is refused. A correct one sets the session flag {@see self::PASSCODE_PASSED}.
     *
     * @throws ValidationException
     */
    public function verifyPasscode(string $passcode, Request $request): void
    {
        $throttleKey = AuthThrottle::passcodeKey($request->ip() ?? '');

        AuthThrottle::ensureNotLimited($throttleKey, AuthThrottle::PASSCODE_MAX, 'passcode');

        $expected = $this->configRepository
            ->get('auth.passcode');

        if (! is_string($expected) || $expected === '' || ! hash_equals($expected, $passcode)) {
            AuthThrottle::hit($throttleKey);

            throw ValidationException::withMessages(['passcode' => __('messages.auth.passcode.invalid')]);
        }

        AuthThrottle::clear($throttleKey);

        $request->session()->put(self::PASSCODE_PASSED, true);
    }

    /**
     * Log a refused sign-in of a known operator and build the error shown on the form.
     */
    private function refuse(Operator $operator, string $reason, string $username, string $field, mixed $message): ValidationException
    {
        $this->activityLogService
            ->loginFailed($operator, $reason, $username);

        return ValidationException::withMessages([$field => $message]);
    }
}
