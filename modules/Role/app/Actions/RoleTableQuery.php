<?php

namespace Modules\Role\Actions;

use App\Models\Role;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the query behind the role DataTable and its export.
 */
final class RoleTableQuery
{
    /** Columns the table may sort by. */
    public const SORTABLE = ['id', 'name', 'guard_name', 'requires_2fa', 'created_at', 'updated_at'];

    /**
     * Roles matching the filters, sorted, with their permission names and an `operators_count`.
     *
     * @param  array{search: string|null, requires_2fa: bool|null, sortColumn: string|null, sortDir: string|null}  $filters
     * @return Builder<Role>
     */
    public function handle(array $filters): Builder
    {
        $query = Role::query()
            ->with('permissions:id,name')
            ->withCount('users as operators_count')
            ->when($filters['search'], fn (Builder $query, string $search) => $query->whereLike('name', "%{$search}%"))
            ->when($filters['requires_2fa'] !== null, fn (Builder $query) => $query->where('requires_2fa', $filters['requires_2fa']));

        return TableSort::apply($query, $filters, self::SORTABLE, 'name');
    }
}
