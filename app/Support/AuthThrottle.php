<?php

namespace App\Support;

use App\Models\Operator;
use Closure;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Rate limits for the sign-in forms: login, 2FA challenge and passcode.
 *
 * Applied inside the controllers rather than as route `throttle:` middleware or
 * in a FormRequest: the auth forms use Precognition, and its live-validation
 * requests never reach the controller body, so they do not use up the allowance.
 *
 * The login limit sits above the account lockout ({@see Operator::MAX_LOGIN_ATTEMPTS}),
 * so an operator's account is blocked before this limit is reached.
 */
class AuthThrottle
{
    public const DECAY_SECONDS = 60;

    /** Attempts per username + IP. */
    public const LOGIN_MAX = 10;

    /** Wrong codes per operator + IP. */
    public const TWO_FACTOR_MAX = 10;

    /** Wrong passcodes per IP. */
    public const PASSCODE_MAX = 5;

    public static function loginKey(string $username, string $ip): string
    {
        return 'login:'.Str::lower($username).'|'.$ip;
    }

    public static function twoFactorKey(int $operatorId, string $ip): string
    {
        return '2fa:'.$operatorId.'|'.$ip;
    }

    public static function passcodeKey(string $ip): string
    {
        return 'passcode:'.$ip;
    }

    public static function hit(string $key): int
    {
        return RateLimiter::hit($key, self::DECAY_SECONDS);
    }

    public static function clear(string $key): void
    {
        RateLimiter::clear($key);
    }

    /**
     * Refuse the request with a 429 validation error on `$field` once `$key` is
     * over its limit. Refused requests still count, so `$onFirstRefusal` runs
     * exactly once per window (when the count first passes the limit) — used to
     * write a single `throttled` audit row instead of one per request.
     *
     * @throws ValidationException
     */
    public static function ensureNotLimited(string $key, int $max, string $field, ?Closure $onFirstRefusal = null): void
    {
        if (! RateLimiter::tooManyAttempts($key, $max)) {
            return;
        }

        if (self::hit($key) === $max + 1 && $onFirstRefusal) {
            $onFirstRefusal();
        }

        $message = __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]);

        throw ValidationException::withMessages([$field => $message])->status(429);
    }
}
