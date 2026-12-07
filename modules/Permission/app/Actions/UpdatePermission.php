<?php

namespace Modules\Permission\Actions;

use App\Models\Permission;

/**
 * Renames a permission.
 */
final class UpdatePermission
{
    /**
     * Give the permission a new name.
     */
    public function handle(Permission $permission, string $name): void
    {
        $permission->forceFill(['name' => $name])->save();
    }
}
