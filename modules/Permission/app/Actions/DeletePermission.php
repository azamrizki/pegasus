<?php

namespace Modules\Permission\Actions;

use App\Models\Permission;

/**
 * Removes a permission.
 */
final class DeletePermission
{
    /**
     * Delete the permission; roles and operators holding it lose it.
     */
    public function handle(Permission $permission): void
    {
        $permission->delete();
    }
}
