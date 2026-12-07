<?php

namespace App\Actions\Table;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Counts the rows a DataTable query matches.
 */
final class CountTableRows
{
    /**
     * The number of rows the query matches, counted the way the paginator counts its total: order,
     * selected columns and eager loads are left out, a grouped query is counted by its groups. The
     * given builder is not modified.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public function handle(Builder $query): int
    {
        return $query->clone()->reorder()->toBase()->getCountForPagination();
    }
}
