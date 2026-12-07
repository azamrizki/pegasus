<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Burns a one-time 2FA recovery code.
 */
final class ConsumeRecoveryCode
{
    /**
     * Remove the matching recovery code (case-insensitive, surrounding spaces ignored).
     *
     * @return bool Whether a code matched and was burned.
     */
    public function handle(Operator $operator, string $code): bool
    {
        $codes = $operator->totp_recovery_codes ?? [];
        $normalized = strtoupper(trim($code));
        $remaining = array_values(array_filter($codes, fn (string $stored): bool => ! hash_equals(strtoupper($stored), $normalized)));

        if (count($remaining) === count($codes)) {
            return false;
        }

        $operator->forceFill(['totp_recovery_codes' => $remaining])->save();

        return true;
    }
}
