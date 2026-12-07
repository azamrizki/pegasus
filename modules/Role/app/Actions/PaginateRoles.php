<?php

namespace Modules\Role\Actions;

use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Reads one page of the role table.
 */
final class PaginateRoles
{
    /**
     * The requested page of a role table query.
     *
     * @param  Builder<Role>  $query
     * @return LengthAwarePaginator<int, Role>
     */
    public function handle(Builder $query, int $perPage): LengthAwarePaginator
    {
        return $query->paginate($perPage);
    }
}
