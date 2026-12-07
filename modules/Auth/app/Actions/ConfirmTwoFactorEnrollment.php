<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Switches two-factor authentication on once the first code was verified.
 */
final class ConfirmTwoFactorEnrollment
{
    /**
     * Mark 2FA as enabled and confirmed now.
     */
    public function handle(Operator $operator): void
    {
        $operator->forceFill([
            'totp_enabled' => true,
            'totp_confirmed_at' => now(),
        ])->save();
    }
}
