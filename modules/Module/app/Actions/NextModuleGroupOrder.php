<?php

namespace Modules\Module\Actions;

use App\Models\ModuleGroup;

/**
 * Finds the slot at the end of the group list.
 */
final class NextModuleGroupOrder
{
    /**
     * One past the number of live groups.
     */
    public function handle(): int
    {
        return ModuleGroup::query()->count() + 1;
    }
}
