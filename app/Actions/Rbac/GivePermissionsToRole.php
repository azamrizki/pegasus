<?php

namespace App\Actions\Rbac;

use App\Models\Role;

/**
 * Attaches permissions to a role found by name.
 */
final class GivePermissionsToRole
{
    /**
     * Give the permissions to the named role. A missing role is skipped.
     *
     * @param  list<string>  $permissions
     */
    public function handle(string $role, array $permissions): void
    {
        Role::query()->where('name', $role)->first()?->givePermissionTo($permissions);
    }
}
