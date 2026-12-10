<?php

namespace Modules\Auth\Services;

use App\Models\Operator;
use App\Services\ActivityLogService;
use App\Services\PinService;
use App\Services\RbacService;
use App\Support\AuthThrottle;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Actions\ClearTwoFactor;
use Modules\Auth\Actions\ConfirmTwoFactorEnrollment;
use Modules\Auth\Actions\ConsumeRecoveryCode;
use Modules\Auth\Actions\CountLoginAttempt;
use Modules\Auth\Actions\FindOperatorById;
use Modules\Auth\Actions\StartTwoFactorEnrollment;
use PragmaRX\Google2FA\Google2FA;

/**
 * TOTP two-factor authentication: the sign-in challenge (authenticator or one-time recovery
 * code, or the PIN for an operator who set one but has no authenticator), the forced enrollment of operators whose role requires 2FA, and the self-service
 * enable / confirm / cancel / disable flow of the settings page.
 */
final readonly class TwoFactorService
{
    /** Recovery codes handed out on enrollment. */
    public const RECOVERY_CODE_COUNT = 8;

    /** Challenge answered with the authenticator app (or a recovery code). */
    public const METHOD_TOTP = 'totp';

    /** Challenge answered with the PIN. */
    public const METHOD_PIN = 'pin';

    public function __construct(
        private AuthService $authService,
        private FindOperatorById $findOperatorById,
        private CountLoginAttempt $countLoginAttempt,
        private ConsumeRecoveryCode $consumeRecoveryCode,
        private StartTwoFactorEnrollment $startTwoFactorEnrollment,
        private ConfirmTwoFactorEnrollment $confirmTwoFactorEnrollment,
        private ClearTwoFactor $clearTwoFactor,
        private ActivityLogService $activityLogService,
        private PinService $pinService,
        private RbacService $rbacService,
        private Google2FA $google2FA,
        private ConfigRepository $configRepository,
    ) {}

    /**
     * How the pending challenge is answered: the authenticator once 2FA is confirmed (a role that
     * requires 2FA always ends up here), otherwise the PIN. Null without a usable challenge.
     *
     * @return self::METHOD_*|null
     */
    public function challengeMethod(Request $request): ?string
    {
        $operator = $this->challengedOperator($request);

        if ($operator === null) {
            return null;
        }

        return $this->methodFor($operator);
    }

    /**
     * Check the code of a pending challenge (a TOTP code, a recovery code that is then burned, or
     * the PIN of an operator without an authenticator) and complete the deferred sign-in. The operator's standing is checked again first, since they
     * may have been blocked or deactivated since the password step; a wrong code counts toward the
     * same lockout as a wrong password.
     *
     * @return bool False when there is no usable challenge and the operator must sign in again.
     *
     * @throws ValidationException
     */
    public function verify(string $code, Request $request): bool
    {
        $operator = $this->challengedOperator($request);

        if ($operator === null) {
            $this->forgetChallenge($request);

            return false;
        }

        $method = $this->methodFor($operator);

        $throttleKey = AuthThrottle::twoFactorKey($operator->id, $request->ip() ?? '');

        AuthThrottle::ensureNotLimited($throttleKey, AuthThrottle::TWO_FACTOR_MAX, 'code', function () use ($operator): void {
            $this->activityLogService
                ->loginFailed($operator, 'throttled', $operator->username);
        });

        if ($operator->blocked) {
            throw $this->abandonChallenge($request, $operator, 'blocked', __('auth.blocked'));
        }

        if (! $operator->active) {
            throw $this->abandonChallenge($request, $operator, 'inactive', __('auth.inactive'));
        }

        if ($method === self::METHOD_PIN) {
            $codeMatches = $this->pinService
                ->matches($operator, $code);
        } else {
            $codeMatches = $this->checkCode($operator, $code);
        }

        if (! $codeMatches) {
            AuthThrottle::hit($throttleKey);

            $attemptsExceeded = $this->countLoginAttempt
                ->handle($operator);

            if ($attemptsExceeded) {
                throw $this->abandonChallenge($request, $operator, 'attempts_exceeded', __('auth.attempts_exceeded'));
            }

            $isPin = $method === self::METHOD_PIN;

            $this->activityLogService
                ->loginFailed($operator, $isPin ? 'invalid_pin' : 'invalid_2fa', $operator->username);

            throw ValidationException::withMessages(['code' => $isPin ? __('auth.pin.invalid') : __('auth.2fa.invalid')]);
        }

        AuthThrottle::clear($throttleKey);

        $remember = $request->session()->pull(AuthService::CHALLENGE_REMEMBER, false) === true;
        $request->session()->forget(AuthService::CHALLENGE_OPERATOR);

        $this->authService
            ->completeLogin($operator, $remember, $request);

        return true;
    }

    /**
     * Whether the operator has confirmed 2FA and has nothing left to enroll.
     */
    public function isEnrolled(Operator $operator): bool
    {
        return $operator->totp_confirmed_at !== null;
    }

    /**
     * The secret and recovery codes the operator is enrolling with. A pending enrollment is
     * reused, so reloading the page keeps the secret already added to the authenticator.
     *
     * @return array{secret: string, otpauthUri: string, recoveryCodes: list<string>}
     */
    public function enrollment(Operator $operator): array
    {
        $secret = $operator->totp_secret;
        $recoveryCodes = $operator->totp_recovery_codes;

        if ($secret === null || $recoveryCodes === null) {
            $secret = $this->google2FA
                ->generateSecretKey();
            $recoveryCodes = $this->generateRecoveryCodes();

            $this->startTwoFactorEnrollment
                ->handle($operator, $secret, $recoveryCodes);
        }

        $appName = $this->configRepository
            ->string('app.name');
        $otpauthUri = $this->google2FA
            ->getQRCodeUrl($appName, $operator->username, $secret);

        return [
            'secret' => $secret,
            'otpauthUri' => $otpauthUri,
            'recoveryCodes' => $recoveryCodes,
        ];
    }

    /**
     * Confirm the enrollment with the first code from the authenticator, rate-limited per operator + IP.
     *
     * @throws ValidationException
     */
    public function confirm(Operator $operator, string $code, Request $request): void
    {
        $throttleKey = AuthThrottle::twoFactorKey($operator->id, $request->ip() ?? '');

        AuthThrottle::ensureNotLimited($throttleKey, AuthThrottle::TWO_FACTOR_MAX, 'code');

        if (! $this->isCurrentTotpCode($operator, $code)) {
            AuthThrottle::hit($throttleKey);

            throw ValidationException::withMessages(['code' => __('auth.2fa.invalid')]);
        }

        AuthThrottle::clear($throttleKey);

        $this->confirmTwoFactorEnrollment
            ->handle($operator);
    }

    /**
     * Whether a role of the operator requires 2FA, so it cannot be switched off.
     */
    public function isRequired(Operator $operator): bool
    {
        return $this->rbacService
            ->requiresTwoFactor($operator);
    }

    /**
     * The enrollment the operator started from the settings page and has not confirmed yet, or null.
     * Unlike {@see self::enrollment()} nothing is created; the recovery codes are only handed out once
     * the enrollment is confirmed.
     *
     * @return array{secret: string, otpauthUri: string}|null
     */
    public function pendingEnrollment(Operator $operator): ?array
    {
        $secret = $operator->totp_secret;

        if ($this->isEnrolled($operator) || $secret === null) {
            return null;
        }

        $appName = $this->configRepository
            ->string('app.name');
        $otpauthUri = $this->google2FA
            ->getQRCodeUrl($appName, $operator->username, $secret);

        return [
            'secret' => $secret,
            'otpauthUri' => $otpauthUri,
        ];
    }

    /**
     * Start an enrollment from the settings page with a fresh secret and recovery codes, replacing any
     * unconfirmed one. Does nothing once 2FA is confirmed.
     */
    public function beginEnrollment(Operator $operator): void
    {
        if ($this->isEnrolled($operator)) {
            return;
        }

        $secret = $this->google2FA
            ->generateSecretKey();

        $this->startTwoFactorEnrollment
            ->handle($operator, $secret, $this->generateRecoveryCodes());
    }

    /**
     * Drop an unconfirmed enrollment. Does nothing once 2FA is confirmed: switching it off goes
     * through {@see self::disable()}.
     */
    public function cancelEnrollment(Operator $operator): void
    {
        if ($this->isEnrolled($operator)) {
            return;
        }

        $this->clearTwoFactor
            ->handle($operator);
    }

    /**
     * Switch 2FA off; the password was already checked by the request. Refused while a role of the
     * operator requires 2FA, since the sign-in gate would only send them back to enroll.
     *
     * @throws ValidationException
     */
    public function disable(Operator $operator): void
    {
        if ($this->isRequired($operator)) {
            throw ValidationException::withMessages(['password' => __('messages.settings.2fa.required')]);
        }

        $this->clearTwoFactor
            ->handle($operator);
    }

    /**
     * The operator's unused recovery codes.
     *
     * @return list<string>
     */
    public function recoveryCodes(Operator $operator): array
    {
        return $operator->totp_recovery_codes ?? [];
    }

    /**
     * The operator of the pending challenge, or null when there is none or they no longer have a
     * second factor to answer it with.
     */
    private function challengedOperator(Request $request): ?Operator
    {
        $operatorId = $request->session()->get(AuthService::CHALLENGE_OPERATOR);

        if (! is_int($operatorId)) {
            return null;
        }

        $operator = $this->findOperatorById
            ->handle($operatorId);

        if ($operator === null) {
            return null;
        }

        $hasPin = $this->pinService
            ->hasPin($operator);

        return $this->isEnrolled($operator) || $hasPin ? $operator : null;
    }

    /**
     * The challenge method of an operator who has a second factor: the authenticator wins over the PIN.
     *
     * @return self::METHOD_*
     */
    private function methodFor(Operator $operator): string
    {
        return $this->isEnrolled($operator) ? self::METHOD_TOTP : self::METHOD_PIN;
    }

    /**
     * Whether the code is the current TOTP code, or a recovery code (which is burned).
     */
    private function checkCode(Operator $operator, string $code): bool
    {
        if ($this->isCurrentTotpCode($operator, $code)) {
            return true;
        }

        return $this->consumeRecoveryCode
            ->handle($operator, $code);
    }

    /**
     * Whether the code is the current TOTP code of the operator's secret; false without a secret.
     */
    private function isCurrentTotpCode(Operator $operator, string $code): bool
    {
        if ($operator->totp_secret === null) {
            return false;
        }

        $verified = $this->google2FA
            ->verifyKey($operator->totp_secret, $code);

        return $verified !== false;
    }

    /**
     * End a pending challenge: log the refusal, drop the challenge from the session and send the
     * operator back to the login form with the same message the password step would show.
     */
    private function abandonChallenge(Request $request, Operator $operator, string $reason, mixed $message): ValidationException
    {
        $this->activityLogService
            ->loginFailed($operator, $reason, $operator->username);

        $this->forgetChallenge($request);

        return ValidationException::withMessages(['username' => $message])->redirectTo(route('auth.login'));
    }

    /**
     * Drop the pending challenge from the session.
     */
    private function forgetChallenge(Request $request): void
    {
        $request->session()->forget([AuthService::CHALLENGE_OPERATOR, AuthService::CHALLENGE_REMEMBER]);
    }

    /**
     * One-time recovery codes in `XXXXX-XXXXX` form.
     *
     * @return list<string>
     */
    private function generateRecoveryCodes(): array
    {
        return array_map(
            fn (): string => strtoupper(Str::random(5).'-'.Str::random(5)),
            range(1, self::RECOVERY_CODE_COUNT),
        );
    }
}
