<?php

namespace Modules\Module\Actions;

use App\Models\Module;

/**
 * Turns a menu entry into a collapsible parent once a sub-menu is placed under it.
 */
final class ConvertModuleToParent
{
    /**
     * Strip the entry's own link and permission: a parent only opens its sub-menus, and the
     * sidebar shows it whenever one of them is visible.
     */
    public function handle(int $moduleId): void
    {
        Module::query()->findOrFail($moduleId)->update([
            'permission' => [],
            'url' => null,
            'route_name' => null,
            'external' => false,
        ]);
    }
}
