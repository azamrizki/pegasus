<?php

namespace Modules\Module\Actions;

use App\Models\Module;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the query behind the Modules DataTable and its export.
 */
final class ModuleTableQuery
{
    /** Columns the table may sort by. */
    public const SORTABLE = ['id', 'name', 'alias', 'label', 'url', 'route_name', 'order', 'active', 'external', 'created_at', 'updated_at'];

    /**
     * Live or archived entries with their group and parent label, narrowed by the search text
     * (name, label or URL) and the active filter, in the requested order (menu order by default).
     *
     * @param  array{search?: string|null, active?: bool|null, archive?: bool, sortColumn?: string|null, sortDir?: string|null}  $filters
     * @return Builder<Module>
     */
    public function handle(array $filters): Builder
    {
        $search = $filters['search'] ?? null;
        $active = $filters['active'] ?? null;
        $query = Module::query()
            ->with(['group:id,label', 'parent:id,label'])
            ->when($filters['archive'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when($search !== null, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('label', "%{$search}%")
                ->orWhereLike('url', "%{$search}%")))
            ->when($active !== null, fn (Builder $query) => $query->where('active', $active));

        return TableSort::apply($query, $filters, self::SORTABLE, 'order');
    }
}
