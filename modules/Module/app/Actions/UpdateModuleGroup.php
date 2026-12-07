<?php

namespace Modules\Module\Actions;

use App\Models\ModuleGroup;

/**
 * Saves the edit form of a menu group.
 */
final class UpdateModuleGroup
{
    /**
     * Update the group; the model writes the `updated` audit row and drops the menu cache.
     *
     * @param  array{alias: string, label: string, active: bool}  $attributes
     */
    public function handle(ModuleGroup $group, array $attributes): void
    {
        $group->update($attributes);
    }
}
