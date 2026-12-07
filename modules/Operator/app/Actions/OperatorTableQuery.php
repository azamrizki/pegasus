<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the query behind the operator DataTable and its export.
 */
final class OperatorTableQuery
{
    /** Columns the table may sort by. */
    public const SORTABLE = ['id', 'username', 'fullname', 'email', 'phone', 'active', 'last_login', 'created_at', 'updated_at'];

    /**
     * The filtered and sorted query: archived or live rows, the search term, the active filter
     * (skipped when empty) and the whitelisted sort. Roles are eager loaded for the role column.
     *
     * @param  array{search?: string|null, archive?: bool|null, active?: bool|null, sortColumn?: string|null, sortDir?: string|null}  $filters
     * @return Builder<Operator>
     */
    public function handle(array $filters): Builder
    {
        $query = Operator::query()->with('roles:id,name');

        if ($filters['archive'] ?? false) {
            $query->onlyTrashed();
        }

        $query->search($filters['search'] ?? null);

        if (isset($filters['active'])) {
            $query->where('active', $filters['active']);
        }

        return TableSort::apply($query, $filters, self::SORTABLE, 'created_at', 'desc');
    }
}
