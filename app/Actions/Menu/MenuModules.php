<?php

namespace App\Actions\Menu;

use App\Models\Module;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the sidebar entries as a flat list, with only the columns the menu needs.
 */
final class MenuModules
{
    /**
     * Every module (menus and sub-menus) in menu order.
     *
     * @return Collection<int, Module>
     */
    public function handle(): Collection
    {
        return Module::query()
            ->select([
                'id',
                'parent_id',
                'module_groups_id',
                'permission',
                'name',
                'alias',
                'label',
                'icon',
                'url',
                'route_name',
                'badge',
                'badge_source',
                'active',
                'external',
                'order',
            ])
            ->orderBy('order')
            ->get();
    }
}
