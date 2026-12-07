<?php

namespace Modules\Module\Actions;

use App\Models\Module;

/**
 * Finds the slot at the end of one branch of the menu.
 */
final class NextModuleOrder
{
    /**
     * One past the number of live siblings: under the parent when one is given, otherwise
     * among the top-level entries of the group.
     */
    public function handle(?int $parentId, ?int $groupId): int
    {
        return Module::query()
            ->when(
                $parentId !== null,
                fn ($query) => $query->where('parent_id', $parentId),
                fn ($query) => $query->whereNull('parent_id')->where('module_groups_id', $groupId),
            )
            ->count() + 1;
    }
}
