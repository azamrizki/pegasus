<?php

namespace Modules\Permission\Actions;

use App\Models\Permission;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the query behind the permission DataTable and its export.
 */
final class PermissionTableQuery
{
    /** Columns the table may sort by. */
    public const SORTABLE = ['id', 'name', 'guard_name', 'created_at', 'updated_at'];

    /**
     * Permissions matching the filters (a missing or null one is skipped), sorted. The action filter matches the name suffix (`operator.read`).
     *
     * @param  array{search?: string|null, action?: string|null, sortColumn?: string|null, sortDir?: string|null}  $filters
     * @return Builder<Permission>
     */
    public function handle(array $filters): Builder
    {
        $query = Permission::query()
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereLike('name', "%{$search}%"))
            ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->whereLike('name', "%.{$action}"));

        return TableSort::apply($query, $filters, self::SORTABLE, 'name');
    }
}
