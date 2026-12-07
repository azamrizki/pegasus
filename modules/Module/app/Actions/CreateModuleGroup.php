<?php

namespace Modules\Module\Actions;

use App\Models\ModuleGroup;

/**
 * Stores a new menu group.
 */
final class CreateModuleGroup
{
    /**
     * Insert the group; the model writes the `created` audit row and drops the menu cache.
     *
     * @param  array{alias: string, label: string, active: bool, order: int}  $attributes
     */
    public function handle(array $attributes): ModuleGroup
    {
        return ModuleGroup::query()->create($attributes);
    }
}
