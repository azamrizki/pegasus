<?php

namespace Modules\Module\Actions;

use App\Models\Module;
use App\Models\ModuleGroup;

/**
 * Counts how many of the submitted ids really are siblings of the level being reordered.
 */
final class CountReorderableEntries
{
    /**
     * Live groups among the ids (scope `group`), live top-level entries of the group (scope
     * `module`), or live sub-menus of the parent (scope `child`).
     *
     * @param  'group'|'module'|'child'  $scope
     * @param  list<int>  $ids
     */
    public function handle(string $scope, ?int $containerId, array $ids): int
    {
        if ($scope === 'group') {
            return ModuleGroup::query()->whereKey($ids)->count();
        }

        return Module::query()
            ->whereKey($ids)
            ->when(
                $scope === 'module',
                fn ($query) => $query->whereNull('parent_id')->where('module_groups_id', $containerId),
                fn ($query) => $query->where('parent_id', $containerId),
            )
            ->count();
    }
}
