<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Applies the DataTable `sortColumn` / `sortDir` filters to a builder
 * through a whitelist.
 *
 * A column outside the whitelist (or a direction other than asc/desc) falls
 * back to the module default instead of erroring or touching arbitrary
 * columns. A trailing primary-key order keeps paging and chunked exports
 * stable when the chosen column has duplicates.
 */
final class TableSort
{
    /**
     * Order the query by the requested column and direction, or the defaults.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, mixed>  $filters  Validated table filters; `sortColumn` and `sortDir` are read.
     * @param  list<string>  $allowed  Sortable columns of the model's own table.
     * @param  'asc'|'desc'  $defaultDir
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, array $filters, array $allowed, string $defaultColumn, string $defaultDir = 'asc'): Builder
    {
        $column = $filters['sortColumn'] ?? null;
        $dir = $filters['sortDir'] ?? null;
        $dir = is_string($dir) ? strtolower($dir) : null;

        if (! is_string($column) || ! in_array($column, $allowed, true)) {
            $column = $defaultColumn;
        }

        if ($dir !== 'asc' && $dir !== 'desc') {
            $dir = $defaultDir;
        }

        $table = $query->getModel()->getTable();
        $key = $query->getModel()->getKeyName();

        $query->orderBy("{$table}.{$column}", $dir);

        if ($column !== $key) {
            $query->orderBy("{$table}.{$key}", $dir);
        }

        return $query;
    }
}
