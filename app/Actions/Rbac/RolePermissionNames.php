<?php

namespace App\Actions\Rbac;

use App\Models\Role;

/**
 * Reads the names of the permissions a role grants.
 */
final class RolePermissionNames
{
    /**
     * The role's permission names.
     *
     * @return list<string>
     */
    public function handle(Role $role): array
    {
        $role->loadMissing('permissions:id,name');

        return array_values(array_filter($role->permissions->pluck('name')->all(), is_string(...)));
    }
}
