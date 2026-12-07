<?php

namespace Modules\Module\Actions;

use App\Models\Module;

/**
 * Checks whether a menu entry is a parent.
 */
final class ModuleHasChildren
{
    /**
     * Whether any sub-menu, archived ones included, hangs off the entry.
     */
    public function handle(Module $module): bool
    {
        return Module::query()->withTrashed()->where('parent_id', $module->id)->exists();
    }
}
