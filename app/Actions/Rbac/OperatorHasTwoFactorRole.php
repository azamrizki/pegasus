<?php

namespace App\Actions\Rbac;

use App\Models\Operator;

/**
 * Checks whether any role of an operator demands two-factor authentication.
 */
final class OperatorHasTwoFactorRole
{
    /**
     * Whether one of the operator's roles has `requires_2fa` set.
     */
    public function handle(Operator $operator): bool
    {
        return $operator->roles()->where('requires_2fa', true)->exists();
    }
}
