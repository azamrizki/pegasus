<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Stores a fresh, still unconfirmed, TOTP secret with its recovery codes.
 */
final class StartTwoFactorEnrollment
{
    /**
     * Save the secret and recovery codes; 2FA stays off until the first code is confirmed.
     *
     * @param  list<string>  $recoveryCodes
     */
    public function handle(Operator $operator, string $secret, array $recoveryCodes): void
    {
        $operator->forceFill([
            'totp_secret' => $secret,
            'totp_recovery_codes' => $recoveryCodes,
            'totp_enabled' => false,
            'totp_confirmed_at' => null,
        ])->save();
    }
}
