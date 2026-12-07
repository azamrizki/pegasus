<?php

namespace App\Services;

use App\Actions\Table\CountTableRows;
use App\Actions\Table\SumTableColumns;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use stdClass;

/**
 * The `summary` every DataTable JSON endpoint sends next to its page of rows.
 *
 * `unfiltered` is how many rows the table holds without its search and filters, so the client can show
 * "filtered from N"; the archive switch is kept, because live and archived rows are two different
 * tables to the operator. It is null when no search or filter is active, since it would only repeat
 * the paginator's `total`. `totals` maps a column to its sum over every row the filtered table matches
 * (not only the current page), for an optional footer row; it is an object, so an empty map encodes
 * as `{}`.
 *
 * @phpstan-type Summary array{unfiltered: int|null, totals: stdClass}
 */
final readonly class TableSummaryService
{
    /** Filter keys that shape the view without narrowing the rows. */
    public const IGNORED_FILTERS = ['archive', 'sortColumn', 'sortDir'];

    public function __construct(
        private CountTableRows $countTableRows,
        private SumTableColumns $sumTableColumns,
    ) {}

    /**
     * The summary of one table view. `$query` builds the module's table query from a filter array: it
     * gets the request filters for the totals, and only `archive` for the unfiltered count, so the
     * table query must skip a missing filter.
     *
     * @template TModel of Model
     *
     * @param  Closure(array<string, mixed>): Builder<TModel>  $query
     * @param  array<string, mixed>  $filters  The validated table filters (`XTableRequest::filters()`).
     * @param  list<string>  $sums  Whitelisted numeric columns of the model's own table to total.
     * @return Summary
     */
    public function summary(Closure $query, array $filters, array $sums = []): array
    {
        $unfiltered = null;
        $totals = [];

        if ($this->isFiltered($filters)) {
            $unfilteredQuery = $query(['archive' => (bool) ($filters['archive'] ?? false)]);
            $unfiltered = $this->countTableRows
                ->handle($unfilteredQuery);
        }

        if ($sums !== []) {
            $filteredQuery = $query($filters);
            $totals = $this->sumTableColumns
                ->handle($filteredQuery, $sums);
        }

        return [
            'unfiltered' => $unfiltered,
            'totals' => (object) $totals,
        ];
    }

    /**
     * Whether a search or filter narrows the rows: any key outside {@see self::IGNORED_FILTERS} whose
     * value is neither null nor an empty string.
     *
     * @param  array<string, mixed>  $filters
     */
    private function isFiltered(array $filters): bool
    {
        foreach ($filters as $key => $value) {
            if (! in_array($key, self::IGNORED_FILTERS, true) && $value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }
}
