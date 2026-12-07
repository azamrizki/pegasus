<?php

namespace Modules\Module\Actions;

use App\Models\Module;
use App\Models\ModuleGroup;

/**
 * Checks whether a menu group still holds entries.
 */
final class ModuleGroupHasModules
{
    /**
     * Whether any entry, archived ones included, sits in the group.
     */
    public function handle(ModuleGroup $group): bool
    {
        return Module::query()->withTrashed()->where('module_groups_id', $group->id)->exists();
    }
}
