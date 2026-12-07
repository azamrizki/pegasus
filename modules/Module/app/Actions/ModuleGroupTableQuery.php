<?php

namespace Modules\Module\Actions;

use App\Models\ModuleGroup;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the query behind the Module Groups DataTable and its export.
 */
final class ModuleGroupTableQuery
{
    /** Columns the table may sort by. */
    public const SORTABLE = ['id', 'label', 'alias', 'order', 'active', 'created_at', 'updated_at'];

    /**
     * Live or archived groups with their count of top-level entries, narrowed by the search
     * text (label or alias) and the active filter, in the requested order (menu order by default).
     *
     * @param  array{search?: string|null, active?: bool|null, archive?: bool, sortColumn?: string|null, sortDir?: string|null}  $filters
     * @return Builder<ModuleGroup>
     */
    public function handle(array $filters): Builder
    {
        $search = $filters['search'] ?? null;
        $active = $filters['active'] ?? null;
        $query = ModuleGroup::query()
            ->withCount('modules')
            ->when($filters['archive'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when($search !== null, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('label', "%{$search}%")
                ->orWhereLike('alias', "%{$search}%")))
            ->when($active !== null, fn (Builder $query) => $query->where('active', $active));

        return TableSort::apply($query, $filters, self::SORTABLE, 'order');
    }
}
