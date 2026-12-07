<?php

namespace Modules\Role\Actions;

use App\Models\Role;

/**
 * Writes the role form onto an existing role.
 */
final class UpdateRole
{
    /**
     * Rename the role, set its 2FA requirement and replace its permissions.
     *
     * @param  list<string>  $permissions
     */
    public function handle(Role $role, string $name, bool $requiresTwoFactor, array $permissions): void
    {
        $role->forceFill(['name' => $name, 'requires_2fa' => $requiresTwoFactor])->save();
        $role->syncPermissions($permissions);
    }
}
