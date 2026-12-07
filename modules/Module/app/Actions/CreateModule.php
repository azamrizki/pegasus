<?php

namespace Modules\Module\Actions;

use App\Models\Module;

/**
 * Stores a new menu entry.
 */
final class CreateModule
{
    /**
     * Insert the entry; the model writes the `created` audit row and drops the menu cache.
     *
     * @param  array{parent_id: int|null, module_groups_id: int|null, name: string, alias: string, label: string, icon: string|null, url: string|null, route_name: string|null, permission: list<string>, external: bool, active: bool, order: int}  $attributes
     */
    public function handle(array $attributes): Module
    {
        return Module::query()->create($attributes);
    }
}
