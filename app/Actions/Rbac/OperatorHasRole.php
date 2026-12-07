<?php

namespace App\Actions\Rbac;

use App\Models\Operator;

/**
 * Checks whether an operator holds a role.
 */
final class OperatorHasRole
{
    /**
     * Whether the operator holds the named role.
     */
    public function handle(Operator $operator, string $role): bool
    {
        return $operator->hasRole($role);
    }
}
