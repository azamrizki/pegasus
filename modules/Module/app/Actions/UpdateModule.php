<?php

namespace Modules\Module\Actions;

use App\Models\Module;

/**
 * Saves the edit form of a menu entry.
 */
final class UpdateModule
{
    /**
     * Update the entry; the model writes the `updated` audit row and drops the menu cache.
     *
     * @param  array{parent_id: int|null, module_groups_id: int|null, name: string, alias: string, label: string, icon: string|null, url: string|null, route_name: string|null, permission: list<string>, external: bool, active: bool, order: int}  $attributes
     */
    public function handle(Module $module, array $attributes): void
    {
        $module->update($attributes);
    }
}
