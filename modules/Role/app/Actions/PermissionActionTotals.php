<?php

namespace Modules\Role\Actions;

use App\Models\Permission;

/**
 * Counts the permission catalogue per action, for the role table's "all or how many" summary.
 */
final class PermissionActionTotals
{
    /**
     * How many permissions end in `.<action>`, for each action. The catalogue is small, so its names are read
     * once and counted here instead of building database-specific aggregate SQL.
     *
     * @param  list<string>  $actions
     * @return array<string, int>
     */
    public function handle(array $actions): array
    {
        $names = array_filter(Permission::query()->pluck('name')->all(), is_string(...));
        $totals = array_fill_keys($actions, 0);

        foreach ($names as $name) {
            $action = str_contains($name, '.') ? substr($name, (int) strrpos($name, '.') + 1) : '';

            if (array_key_exists($action, $totals)) {
                $totals[$action]++;
            }
        }

        return $totals;
    }
}
