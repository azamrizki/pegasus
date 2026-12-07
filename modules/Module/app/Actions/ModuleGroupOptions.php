<?php

namespace Modules\Module\Actions;

use App\Models\ModuleGroup;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the groups a menu entry can be placed in.
 */
final class ModuleGroupOptions
{
    /**
     * Active groups (id, label) in menu order.
     *
     * @return Collection<int, ModuleGroup>
     */
    public function handle(): Collection
    {
        return ModuleGroup::query()->where('active', true)->orderBy('order')->get(['id', 'label']);
    }
}
