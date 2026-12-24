<?php

namespace Modules\Log\Actions;

use App\Models\OperatorLog;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Builds the query behind the operator log DataTable and its export.
 */
final class OperatorLogTableQuery
{
    /** Columns the table may sort by. */
    public const SORTABLE = ['id', 'created_at', 'ip', 'event', 'subject_type'];

    /**
     * Log rows matching the filters (a missing or null one is skipped), newest first unless asked otherwise, with their operator (archived
     * operators included, so old rows keep their author). `created_from` / `created_before` are the storage-timezone bounds (`>=` / `<`)
     * of the picked days, which the service works out from the display timezone.
     *
     * @param  array{search?: string|null, event?: string|null, operator_id?: int|null, created_from?: string|null, created_before?: string|null, sortColumn?: string|null, sortDir?: string|null}  $filters
     * @return Builder<OperatorLog>
     */
    public function handle(array $filters): Builder
    {
        $query = OperatorLog::query()
            ->with(['operator' => fn (BelongsTo $operator) => $operator->withTrashed()->select(['id', 'username', 'fullname'])])
            ->when($filters['event'] ?? null, fn (Builder $query, string $event) => $query->where('event', $event))
            ->when($filters['operator_id'] ?? null, fn (Builder $query, int $operatorId) => $query->where('operator_id', $operatorId))
            ->when($filters['created_from'] ?? null, fn (Builder $query, string $from) => $query->where('created_at', '>=', $from))
            ->when($filters['created_before'] ?? null, fn (Builder $query, string $before) => $query->where('created_at', '<', $before))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->whereLike('ip', "%{$search}%")
                ->orWhereLike('event', "%{$search}%")
                ->orWhereLike('subject_type', "%{$search}%")
                ->orWhereHas('operator', fn (Builder $operator) => $operator
                    ->withTrashed()
                    ->where(fn (Builder $operator) => $operator->whereLike('username', "%{$search}%")->orWhereLike('fullname', "%{$search}%")))));

        return TableSort::apply($query, $filters, self::SORTABLE, 'created_at', 'desc');
    }
}
