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
     * Roles matching the filters (a missing or null one is skipped), sorted, with their permission names and an `operators_count`.
     *
     * @param  array{search?: string|null, requires_2fa?: bool|null, sortColumn?: string|null, sortDir?: string|null}  $filters
     * @return Builder<Role>
     */
    public function handle(array $filters): Builder
    {
        $requiresTwoFactor = $filters['requires_2fa'] ?? null;
        $query = Role::query()
            ->with('permissions:id,name')
            ->withCount('users as operators_count')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereLike('name', "%{$search}%"))
            ->when($requiresTwoFactor !== null, fn (Builder $query) => $query->where('requires_2fa', $requiresTwoFactor));

        return TableSort::apply($query, $filters, self::SORTABLE, 'name');
    }
}
