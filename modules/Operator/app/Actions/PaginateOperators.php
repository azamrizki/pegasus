<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reads one page of the operator table.
 */
final class PaginateOperators
{
    /**
     * Run the table query for one page; the page number is read from the request.
     *
     * @param  Builder<Operator>  $query
     * @return LengthAwarePaginator<int, Operator>
     */
    public function handle(Builder $query, int $perPage): LengthAwarePaginator
    {
        return $query->paginate($perPage);
    }
}
