<?php

namespace App\Actions\Rbac;

use App\Models\Module;

/**
 * Stores the permission list that decides who sees a menu entry.
 */
final class UpdateModulePermission
{
    /**
     * Replace the module's `permission` list.
     *
     * @param  list<string>  $permissions
     */
    public function handle(Module $module, array $permissions): void
    {
        $module->update(['permission' => $permissions]);
    }
}
