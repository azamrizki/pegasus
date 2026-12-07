<?php

namespace Modules\Module\Actions;

use App\Models\Module;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the entries a menu entry can be nested under.
 */
final class ParentModuleOptions
{
    /**
     * Top-level entries (id, label) in menu order, without the entry being edited.
     *
     * @return Collection<int, Module>
     */
    public function handle(?int $exceptId = null): Collection
    {
        return Module::query()
            ->whereNull('parent_id')
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->orderBy('order')
            ->get(['id', 'label']);
    }
}
