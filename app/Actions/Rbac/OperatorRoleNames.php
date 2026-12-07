<?php

namespace App\Actions\Rbac;

use App\Models\Operator;

/**
 * Reads the names of the roles an operator holds.
 */
final class OperatorRoleNames
{
    /**
     * The operator's role names.
     *
     * @return list<string>
     */
    public function handle(Operator $operator): array
    {
        $operator->loadMissing('roles:id,name');

        return array_values(array_filter($operator->roles->pluck('name')->all(), is_string(...)));
    }
}
