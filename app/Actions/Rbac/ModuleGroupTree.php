<?php

namespace App\Actions\Rbac;

use App\Models\ModuleGroup;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the menu groups with their modules and sub-menus, in sidebar order.
 */
final class ModuleGroupTree
{
    /**
     * Every group ordered by `order`, with `modules` and `modules.children` loaded in order.
     *
     * @return Collection<int, ModuleGroup>
     */
    public function handle(): Collection
    {
        return ModuleGroup::query()
            ->orderBy('order')
            ->with(['modules' => fn ($query) => $query->orderBy('order')->with('children')])
            ->get();
    }
}
