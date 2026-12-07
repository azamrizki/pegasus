<?php

namespace Modules\Permission\Actions;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Reads one page of the permission table.
 */
final class PaginatePermissions
{
    /**
     * The requested page of a permission table query.
     *
     * @param  Builder<Permission>  $query
     * @return LengthAwarePaginator<int, Permission>
     */
    public function handle(Builder $query, int $perPage): LengthAwarePaginator
    {
        return $query->paginate($perPage);
    }
}
