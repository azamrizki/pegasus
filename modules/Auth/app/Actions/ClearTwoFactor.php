<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Removes an operator's TOTP secret and recovery codes: 2FA switched off, or an enrollment dropped.
 */
final class ClearTwoFactor
{
    /**
     * Forget the secret and recovery codes and mark 2FA as off and unconfirmed.
     */
    public function handle(Operator $operator): void
    {
        $operator->forceFill([
            'totp_secret' => null,
            'totp_recovery_codes' => null,
            'totp_enabled' => false,
            'totp_confirmed_at' => null,
        ])->save();
    }
}
