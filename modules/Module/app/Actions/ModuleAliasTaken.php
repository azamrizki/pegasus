<?php

namespace Modules\Module\Actions;

use App\Models\Module;

/**
 * Checks whether a menu entry alias is in use.
 */
final class ModuleAliasTaken
{
    /**
     * Whether another entry, archived ones included, already uses the alias.
     */
    public function handle(string $alias, ?int $exceptId = null): bool
    {
        return Module::query()
            ->withTrashed()
            ->where('alias', $alias)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }
}
