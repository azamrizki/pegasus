<?php

namespace Modules\Permission\Actions;

use App\Models\Permission;

/**
 * Inserts a permission.
 */
final class CreatePermission
{
    /**
     * Create the permission on the default guard.
     */
    public function handle(string $name): Permission
    {
        $permission = new Permission;
        $permission->forceFill(['name' => $name])->save();

        return $permission;
    }
}
