<?php

namespace App\Services;

use App\Actions\Pin\ClearOperatorPin;
use App\Actions\Pin\SetOperatorPin;
use App\Models\Operator;
use App\Support\AuthThrottle;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The operator's 6-digit PIN: setting and removing it, confirming a sensitive action with it, and the
 * lock screen it unlocks. The sign-in challenge with the PIN lives in the Auth module's TwoFactorService.
 *
 * Confirmation is one-shot: the confirm dialog posts the PIN, a correct one stamps the session, and the
 * next request behind the `pin.confirm` middleware consumes the stamp, so every sensitive action asks again.
 * While a superadmin is signed in as another operator ({@see ImpersonationService}), the confirm dialog asks
 * for the superadmin's own PIN ({@see self::holder()}).
 */
final readonly class PinService
{
    /** Digits of a PIN. */
    public const LENGTH = 6;

    /** Session key holding the unix time of the last correct PIN on the confirm dialog. */
    public const CONFIRMED_AT = 'pin:confirmed_at';

    /** Seconds a confirmation stays usable by the action that follows it. */
    public const CONFIRM_TTL = 120;

    /** Session flag set while the screen is locked. */
    public const LOCKED = 'pin:locked';

    /** Session key counting wrong PINs on the lock screen since it was locked. */
    public const UNLOCK_ATTEMPTS = 'pin:unlock_attempts';

    /** Wrong PINs on the lock screen before the operator is signed out. */
    public const UNLOCK_MAX = 5;

    /** Preference key of the idle minutes before the screen locks itself; 0 is never. */
    public const LOCK_AFTER = 'lock_after';

    /** Idle minutes the operator may choose for {@see self::LOCK_AFTER}. */
    public const LOCK_AFTER_OPTIONS = [0, 5, 15, 30, 60];

    public function __construct(
        private SetOperatorPin $setOperatorPin,
        private ClearOperatorPin $clearOperatorPin,
        private PreferenceService $preferenceService,
        private Hasher $hasher,
        private ImpersonationService $impersonationService,
    ) {}

    /**
     * Whose PIN confirms a sensitive action of the signed-in operator: the impersonating superadmin's
     * while one is signed in as the operator, otherwise the operator's own.
     */
    public function holder(Operator $operator, Request $request): Operator
    {
        $impersonator = $this->impersonationService
            ->impersonator($request);

        return $impersonator ?? $operator;
    }

    /**
     * Whether the operator has set a PIN.
     */
    public function hasPin(Operator $operator): bool
    {
        return $operator->pin !== null;
    }

    /**
     * Whether the PIN is the operator's; false without a PIN.
     */
    public function matches(Operator $operator, string $pin): bool
    {
        if ($operator->pin === null) {
            return false;
        }

        return $this->hasher
            ->check($pin, $operator->pin);
    }

    /**
     * Set or replace the PIN; the current password was already checked by the request.
     */
    public function set(Operator $operator, string $pin): void
    {
        $this->setOperatorPin
            ->handle($operator, $pin);
    }

    /**
     * Remove the PIN and drop the confirmation and lock state that depend on it.
     */
    public function remove(Operator $operator, Request $request): void
    {
        $this->clearOperatorPin
            ->handle($operator);

        $request->session()->forget([self::CONFIRMED_AT, self::LOCKED, self::UNLOCK_ATTEMPTS]);
    }

    /**
     * Idle minutes before the screen locks itself, one of {@see self::LOCK_AFTER_OPTIONS}; 0 is never.
     */
    public function lockAfter(Operator $operator): int
    {
        $stored = $this->preferenceService
            ->get($operator, self::LOCK_AFTER);
        $minutes = (int) $stored;

        return in_array($minutes, self::LOCK_AFTER_OPTIONS, true) ? $minutes : 0;
    }

    /**
     * Store the idle minutes before the screen locks itself.
     */
    public function setLockAfter(Operator $operator, int $minutes): void
    {
        $this->preferenceService
            ->set($operator, self::LOCK_AFTER, (string) $minutes);
    }

    /**
     * Check the PIN of the confirm dialog against the {@see self::holder()}'s, rate-limited per holder + IP,
     * and stamp the session so the next sensitive request passes.
     *
     * @throws ValidationException
     */
    public function confirm(Operator $operator, string $pin, Request $request): void
    {
        $holder = $this->holder($operator, $request);
        $throttleKey = AuthThrottle::pinKey($holder->id, $request->ip() ?? '');

        AuthThrottle::ensureNotLimited($throttleKey, AuthThrottle::PIN_MAX, 'pin');

        if (! $this->matches($holder, $pin)) {
            AuthThrottle::hit($throttleKey);

            throw ValidationException::withMessages(['pin' => __('auth.pin.invalid')]);
        }

        AuthThrottle::clear($throttleKey);

        $request->session()->put(self::CONFIRMED_AT, now()->getTimestamp());
    }

    /**
     * Use up the confirmation stamp: true when the PIN was confirmed within {@see self::CONFIRM_TTL} seconds.
     */
    public function consumeConfirmation(Request $request): bool
    {
        $confirmedAt = $request->session()->pull(self::CONFIRMED_AT);

        return is_int($confirmedAt) && now()->getTimestamp() - $confirmedAt <= self::CONFIRM_TTL;
    }

    /**
     * Lock the screen. Without a PIN there is nothing to unlock it with, so nothing happens; nor while a
     * superadmin is signed in as the operator ({@see ImpersonationService}): the PIN would be the operator's.
     *
     * @return bool Whether the screen is now locked.
     */
    public function lock(Operator $operator, Request $request): bool
    {
        if (! $this->hasPin($operator) || $request->session()->has(ImpersonationService::SESSION_KEY)) {
            return false;
        }

        $request->session()->put(self::LOCKED, true);
        $request->session()->forget([self::CONFIRMED_AT, self::UNLOCK_ATTEMPTS]);

        return true;
    }

    /**
     * Whether the screen is locked; never while the operator has no PIN.
     */
    public function isLocked(Operator $operator, Request $request): bool
    {
        return $this->hasPin($operator) && $request->session()->get(self::LOCKED) === true;
    }

    /**
     * Unlock the screen with the PIN. Wrong PINs are counted in the session for as long as the screen stays
     * locked, so waiting out a rate limit does not give more guesses.
     *
     * @return bool False on the {@see self::UNLOCK_MAX}th wrong PIN: the caller signs the operator out.
     *
     * @throws ValidationException
     */
    public function unlock(Operator $operator, string $pin, Request $request): bool
    {
        if (! $this->matches($operator, $pin)) {
            $attempts = (int) $request->session()->get(self::UNLOCK_ATTEMPTS, 0) + 1;

            if ($attempts >= self::UNLOCK_MAX) {
                return false;
            }

            $request->session()->put(self::UNLOCK_ATTEMPTS, $attempts);

            throw ValidationException::withMessages(['pin' => __('auth.pin.attempts', ['count' => self::UNLOCK_MAX - $attempts])]);
        }

        $request->session()->forget([self::LOCKED, self::UNLOCK_ATTEMPTS]);

        return true;
    }
}
