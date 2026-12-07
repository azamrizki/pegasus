<?php

namespace Modules\Role\Actions;

use App\Models\Role;

/**
 * Inserts a role with its permissions.
 */
final class CreateRole
{
    /**
     * Create the role on the default guard and grant it exactly these permissions.
     *
     * @param  list<string>  $permissions
     */
    public function handle(string $name, bool $requiresTwoFactor, array $permissions): Role
    {
        $role = new Role;
        $role->forceFill(['name' => $name, 'requires_2fa' => $requiresTwoFactor])->save();
        $role->syncPermissions($permissions);

        return $role;
    }
}
