<?php

namespace Modules\Auth\Services;

use App\Models\Operator;
use App\Services\ActivityLogService;
use App\Services\RbacService;
use App\Support\AuthThrottle;
use Illuminate\Config\Repository as Config;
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
 * code), the forced enrollment of operators whose role requires 2FA, and the self-service
 * enable / confirm / cancel / disable flow of the settings page.
 */
final readonly class TwoFactorService
{
    /** Recovery codes handed out on enrollment. */
    public const RECOVERY_CODE_COUNT = 8;

    public function __construct(
        private AuthService $authService,
        private FindOperatorById $findOperatorById,
        private CountLoginAttempt $countLoginAttempt,
        private ConsumeRecoveryCode $consumeRecoveryCode,
        private StartTwoFactorEnrollment $startEnrollment,
        private ConfirmTwoFactorEnrollment $confirmEnrollment,
        private ClearTwoFactor $clearTwoFactor,
        private ActivityLogService $activityLog,
        private RbacService $rbac,
        private Google2FA $google2fa,
        private Config $config,
    ) {}

    /**
     * Whether this session passed the password step and waits for a 2FA code.
     */
    public function hasPendingChallenge(Request $request): bool
    {
        return $request->session()->has(AuthService::CHALLENGE_OPERATOR);
    }

    /**
     * Check the code of a pending challenge (a TOTP code, or a recovery code that is then burned)
     * and complete the deferred sign-in. The operator's standing is checked again first, since they
     * may have been blocked or deactivated since the password step; a wrong code counts toward the
     * same lockout as a wrong password.
     *
     * @return bool False when there is no usable challenge and the operator must sign in again.
     *
     * @throws ValidationException
     */
    public function verify(string $code, Request $request): bool
    {
        $operatorId = $request->session()->get(AuthService::CHALLENGE_OPERATOR);
        $operator = is_int($operatorId) ? $this->findOperatorById->handle($operatorId) : null;

        if ($operator === null || $operator->totp_confirmed_at === null) {
            $this->forgetChallenge($request);

            return false;
        }

        $throttleKey = AuthThrottle::twoFactorKey($operator->id, $request->ip() ?? '');

        AuthThrottle::ensureNotLimited($throttleKey, AuthThrottle::TWO_FACTOR_MAX, 'code', function () use ($operator): void {
            $this->activityLog->loginFailed($operator, 'throttled', $operator->username);
        });

        if ($operator->blocked) {
            throw $this->abandonChallenge($request, $operator, 'blocked', __('auth.blocked'));
        }

        if (! $operator->active) {
            throw $this->abandonChallenge($request, $operator, 'inactive', __('auth.inactive'));
        }

        if (! $this->checkCode($operator, $code)) {
            AuthThrottle::hit($throttleKey);

            if ($this->countLoginAttempt->handle($operator)) {
                throw $this->abandonChallenge($request, $operator, 'attempts_exceeded', __('auth.attempts_exceeded'));
            }

            $this->activityLog->loginFailed($operator, 'invalid_2fa', $operator->username);

            throw ValidationException::withMessages(['code' => __('auth.2fa.invalid')]);
        }

        AuthThrottle::clear($throttleKey);

        $remember = $request->session()->pull(AuthService::CHALLENGE_REMEMBER, false) === true;
        $request->session()->forget(AuthService::CHALLENGE_OPERATOR);

        $this->authService->completeLogin($operator, $remember, $request);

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
            $secret = $this->google2fa->generateSecretKey();
            $recoveryCodes = $this->generateRecoveryCodes();

            $this->startEnrollment->handle($operator, $secret, $recoveryCodes);
        }

        return [
            'secret' => $secret,
            'otpauthUri' => $this->google2fa->getQRCodeUrl($this->config->string('app.name'), $operator->username, $secret),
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

        if ($operator->totp_secret === null || ! $this->google2fa->verifyKey($operator->totp_secret, $code)) {
            AuthThrottle::hit($throttleKey);

            throw ValidationException::withMessages(['code' => __('auth.2fa.invalid')]);
        }

        AuthThrottle::clear($throttleKey);

        $this->confirmEnrollment->handle($operator);
    }

    /**
     * Whether a role of the operator requires 2FA, so it cannot be switched off.
     */
    public function isRequired(Operator $operator): bool
    {
        return $this->rbac->requiresTwoFactor($operator);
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

        return [
            'secret' => $secret,
            'otpauthUri' => $this->google2fa->getQRCodeUrl($this->config->string('app.name'), $operator->username, $secret),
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

        $this->startEnrollment->handle($operator, $this->google2fa->generateSecretKey(), $this->generateRecoveryCodes());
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

        $this->clearTwoFactor->handle($operator);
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

        $this->clearTwoFactor->handle($operator);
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
     * Whether the code is the current TOTP code, or a recovery code (which is burned).
     */
    private function checkCode(Operator $operator, string $code): bool
    {
        if ($operator->totp_secret !== null && $this->google2fa->verifyKey($operator->totp_secret, $code)) {
            return true;
        }

        return $this->consumeRecoveryCode->handle($operator, $code);
    }

    /**
     * End a pending challenge: log the refusal, drop the challenge from the session and send the
     * operator back to the login form with the same message the password step would show.
     */
    private function abandonChallenge(Request $request, Operator $operator, string $reason, mixed $message): ValidationException
    {
        $this->activityLog->loginFailed($operator, $reason, $operator->username);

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
