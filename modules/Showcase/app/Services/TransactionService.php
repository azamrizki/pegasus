<?php

namespace Modules\Showcase\Services;

use App\Services\DisplayTimezoneService;
use App\Services\TableSummaryService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as LengthAwarePaginatorContract;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Showcase\Http\Requests\TransactionTableRequest;
use Modules\Showcase\Support\ShowcaseTransactions;
use stdClass;

/**
 * The table showcase (/showcase/table): a DataTable over made-up transactions, kept in memory instead of the
 * database, with the same JSON a module table sends (a page of rows plus its `summary`) and the
 * figures of the summary cards above it.
 *
 * The made-up times are generated in the operator's display timezone ({@see DisplayTimezoneService}) and shown
 * as they are, so "today", "yesterday" and the period filters are days of that timezone, like real data.
 *
 * @phpstan-import-type ShowcaseTransaction from ShowcaseTransactions
 * @phpstan-import-type TransactionFilters from TransactionTableRequest
 */
final class TransactionService
{
    /** Columns the table may sort by. */
    public const SORTABLE = ['ref', 'username', 'amount', 'requested_at', 'processed_at'];

    /** @var Collection<int, ShowcaseTransaction>|null */
    private ?Collection $rows = null;

    public function __construct(
        private readonly DisplayTimezoneService $displayTimezoneService,
    ) {}

    /**
     * One page of the filtered and sorted rows.
     *
     * @param  TransactionFilters  $filters
     * @return LengthAwarePaginatorContract<int, ShowcaseTransaction>
     */
    public function table(array $filters, int $perPage, int $page): LengthAwarePaginatorContract
    {
        $rows = $this->sort($this->filter($filters), $filters);

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page);
    }

    /**
     * The row count without filters (null when none is active) and the amount over every filtered row.
     *
     * @param  TransactionFilters  $filters
     * @return array{unfiltered: int|null, totals: stdClass}
     */
    public function summary(array $filters): array
    {
        $narrowed = array_filter(
            $filters,
            fn (mixed $value, string $key): bool => ! in_array($key, TableSummaryService::IGNORED_FILTERS, true) && $value !== null && $value !== '',
            ARRAY_FILTER_USE_BOTH,
        );

        return [
            'unfiltered' => $narrowed === [] ? null : $this->all()->count(),
            'totals' => (object) ['amount' => $this->filter($filters)->sum('amount')],
        ];
    }

    /**
     * Today's deposits, withdrawals, net flow and waiting requests, each compared with yesterday.
     *
     * @return array{deposits: array{amount: int, count: int, previous: int}, withdrawals: array{amount: int, count: int, previous: int}, net: array{amount: int, previous: int}, pending: array{amount: int, count: int, oldest: string|null}}
     */
    public function stats(): array
    {
        $today = $this->today();
        $rows = $this->all();
        $on = fn (CarbonImmutable $day, string $type): Collection => $rows->filter(
            fn (array $row): bool => $row['type'] === $type && $row['status'] === 'accepted' && str_starts_with($row['requested_at'], $day->toDateString()),
        );

        $deposits = $on($today, 'deposit');
        $withdrawals = $on($today, 'withdraw');
        $previousDeposits = (int) $on($today->subDay(), 'deposit')->sum('amount');
        $previousWithdrawals = (int) $on($today->subDay(), 'withdraw')->sum('amount');
        $pending = $rows->where('status', 'pending');

        return [
            'deposits' => ['amount' => (int) $deposits->sum('amount'), 'count' => $deposits->count(), 'previous' => $previousDeposits],
            'withdrawals' => ['amount' => (int) $withdrawals->sum('amount'), 'count' => $withdrawals->count(), 'previous' => $previousWithdrawals],
            'net' => ['amount' => (int) $deposits->sum('amount') - (int) $withdrawals->sum('amount'), 'previous' => $previousDeposits - $previousWithdrawals],
            'pending' => ['amount' => (int) $pending->sum('amount'), 'count' => $pending->count(), 'oldest' => $pending->min('requested_at')],
        ];
    }

    /**
     * The first moment of today in the display timezone.
     */
    private function today(): CarbonImmutable
    {
        $timezone = $this->displayTimezoneService
            ->timezone();

        return CarbonImmutable::today($timezone);
    }

    /**
     * Every row, generated once per request.
     *
     * @return Collection<int, ShowcaseTransaction>
     */
    private function all(): Collection
    {
        return $this->rows ??= collect(ShowcaseTransactions::rows($this->today()));
    }

    /**
     * The rows matching the search and the filters.
     *
     * @param  TransactionFilters  $filters
     * @return Collection<int, ShowcaseTransaction>
     */
    private function filter(array $filters): Collection
    {
        $search = mb_strtolower($filters['search'] ?? '');
        $from = $this->periodStart($filters['period'] ?? null);
        $until = ($filters['period'] ?? null) === 'yesterday' ? $this->today()->toDateTimeString() : null;

        return $this->all()->filter(function (array $row) use ($filters, $search, $from, $until): bool {
            if ($search !== '' && ! str_contains(mb_strtolower($row['ref'].' '.$row['username'].' '.$row['fullname'].' '.str_replace(' ', '', $row['account'])), str_replace(' ', '', $search))) {
                return false;
            }

            return ($from === null || $row['requested_at'] >= $from)
                && ($until === null || $row['requested_at'] < $until)
                && ($filters['status'] === null || $row['status'] === $filters['status'])
                && ($filters['type'] === null || $row['type'] === $filters['type'])
                && ($filters['bank'] === null || $row['bank'] === $filters['bank'])
                && ($filters['amount_min'] === null || $row['amount'] >= $filters['amount_min'])
                && ($filters['amount_max'] === null || $row['amount'] <= $filters['amount_max']);
        })->values();
    }

    /**
     * The first moment of a period, or null for all of them.
     */
    private function periodStart(?string $period): ?string
    {
        $today = $this->today();

        return match ($period) {
            'today' => $today->toDateTimeString(),
            'yesterday' => $today->subDay()->toDateTimeString(),
            '7d' => $today->subDays(6)->toDateTimeString(),
            '30d' => $today->subDays(29)->toDateTimeString(),
            default => null,
        };
    }

    /**
     * The rows in the asked order (whitelisted column, newest request first by default), ties by id.
     *
     * @param  Collection<int, ShowcaseTransaction>  $rows
     * @param  TransactionFilters  $filters
     * @return Collection<int, ShowcaseTransaction>
     */
    private function sort(Collection $rows, array $filters): Collection
    {
        $column = in_array($filters['sortColumn'], self::SORTABLE, true) ? $filters['sortColumn'] : 'requested_at';
        $direction = $filters['sortDir'] === 'asc' ? 1 : -1;

        return $rows->sort(function (array $a, array $b) use ($column, $direction): int {
            $order = ($a[$column] ?? '') <=> ($b[$column] ?? '');

            return ($order === 0 ? $a['id'] <=> $b['id'] : $order) * $direction;
        })->values();
    }
}
