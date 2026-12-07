<?php

namespace Modules\Log\Actions;

use App\Models\OperatorLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Reads one page of the operator log table.
 */
final class PaginateOperatorLogs
{
    /**
     * The requested page of an operator log table query; the page number is read from the request.
     *
     * @param  Builder<OperatorLog>  $query
     * @return LengthAwarePaginator<int, OperatorLog>
     */
    public function handle(Builder $query, int $perPage): LengthAwarePaginator
    {
        return $query->paginate($perPage);
    }
}
