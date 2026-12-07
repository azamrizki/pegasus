<?php

namespace Modules\Role\Actions;

use App\Models\Role;

/**
 * Reads the permission names a role grants, for the edit form, the table summary and the audit snapshots.
 */
final class RolePermissionNames
{
    /**
     * The role's permission names, sorted. Uses the eager-loaded relation when the caller loaded it.
     *
     * @return list<string>
     */
    public function handle(Role $role): array
    {
        $role->loadMissing('permissions:id,name');

        $names = array_values(array_filter($role->permissions->pluck('name')->all(), is_string(...)));
        sort($names);

        return $names;
    }
}
