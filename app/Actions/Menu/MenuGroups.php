<?php

namespace App\Actions\Menu;

use App\Models\ModuleGroup;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the sidebar headings, with only the columns the menu needs.
 */
final class MenuGroups
{
    /**
     * Every module group in menu order.
     *
     * @return Collection<int, ModuleGroup>
     */
    public function handle(): Collection
    {
        return ModuleGroup::query()->select(['id', 'alias', 'label', 'order', 'active'])->orderBy('order')->get();
    }
}
