<?php

namespace Modules\Module\Actions;

use App\Models\ModuleGroup;

/**
 * Checks whether a menu group alias is in use.
 */
final class ModuleGroupAliasTaken
{
    /**
     * Whether another group, archived ones included (the column is unique), already uses the alias.
     */
    public function handle(string $alias, ?int $exceptId = null): bool
    {
        return ModuleGroup::query()
            ->withTrashed()
            ->where('alias', $alias)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }
}
