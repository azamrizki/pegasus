<?php

namespace App\Actions\Rbac;

use App\Models\Operator;

/**
 * Reads the names of the permissions given to an operator directly, not through a role.
 */
final class OperatorDirectPermissionNames
{
    /**
     * The operator's direct permission names.
     *
     * @return list<string>
     */
    public function handle(Operator $operator): array
    {
        $operator->loadMissing('permissions:id,name');

        return array_values(array_filter($operator->permissions->pluck('name')->all(), is_string(...)));
    }
}
