<?php

namespace App\Actions\Rbac;

use App\Models\Operator;

/**
 * Reads the permission names an operator holds, directly and through its roles.
 */
final class OperatorPermissionNames
{
    /**
     * The operator's permission names.
     *
     * @return list<string>
     */
    public function handle(Operator $operator): array
    {
        return array_values(array_filter($operator->getAllPermissions()->pluck('name')->all(), is_string(...)));
    }
}
