<?php

namespace Modules\Log\Services;

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Services\DisplayTimezoneService;
use App\Services\TableExportService;
use App\Services\TableSummaryService;
use App\Support\UserAgent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Log\Actions\OperatorLogAuthors;
use Modules\Log\Actions\OperatorLogEvents;
use Modules\Log\Actions\OperatorLogTableQuery;
use Modules\Log\Actions\PaginateOperatorLogs;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The operator log: the audit trail written by ActivityLogService, read-only. Lists it with filters,
 * exports it, and shapes each row for the detail drawer (before/after diff, context). Times are shown in the
 * display timezone: the row's own and the snapshot values of the subject's date-time attributes. The date
 * filter picks whole days of the display timezone.
 *
 * @phpstan-type TableFilters array{search: string|null, event: string|null, operator_id: int|null, date_from: string|null, date_to: string|null, sortColumn: string|null, sortDir: string|null}
 *
 * @phpstan-import-type Summary from TableSummaryService
 *
 * @phpstan-type Change array{field: string, before: string|null, after: string|null, changed: bool}
 * @phpstan-type TableRow array{id: int, created_at: string|null, event: string, ip: string|null, user_agent: string|null, browser: string|null, os: string|null, operator: array{id: int, username: string, fullname: string|null}|null, subject: array{type: string, name: string, id: int|null}|null, changes: list<Change>, context: string|null}
 * @phpstan-type FilterOptions array{events: list<string>, operators: list<array{id: int, label: string}>}
 */
final readonly class OperatorLogService
{
    /** Module slug: export file name and audit context. */
    public const SLUG = 'log-operator';

    public function __construct(
        private TableExportService $tableExportService,
        private TableSummaryService $tableSummaryService,
        private DisplayTimezoneService $displayTimezoneService,
        private OperatorLogTableQuery $operatorLogTableQuery,
        private PaginateOperatorLogs $paginateOperatorLogs,
        private OperatorLogEvents $operatorLogEvents,
        private OperatorLogAuthors $operatorLogAuthors,
    ) {}

    /**
     * The choices of the table's filters: the events present in the log and the operators who wrote it.
     *
     * @return FilterOptions
     */
    public function filterOptions(): array
    {
        $events = $this->operatorLogEvents
            ->handle();
        $authors = $this->operatorLogAuthors
            ->handle();

        return [
            'events' => $events,
            'operators' => array_values($authors->map(fn (Operator $operator): array => [
                'id' => $operator->id,
                'label' => $operator->fullname ? "{$operator->fullname} ({$operator->username})" : $operator->username,
            ])->all()),
        ];
    }

    /**
     * One page of the operator log table.
     *
     * @param  TableFilters  $filters
     * @return LengthAwarePaginator<int, TableRow>
     */
    public function table(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->operatorLogTableQuery
            ->handle($this->queryFilters($filters));

        return $this->paginateOperatorLogs
            ->handle($query, $perPage)
            ->through(fn (OperatorLog $log): array => $this->tableRow($log));
    }

    /**
     * The summary of the same table view: the row count without search and filters (null when none
     * is active) and no column totals.
     *
     * @param  TableFilters  $filters
     * @return Summary
     */
    public function tableSummary(array $filters): array
    {
        return $this->tableSummaryService
            ->summary(fn (array $queryFilters): Builder => $this->operatorLogTableQuery
                ->handle($this->queryFilters($queryFilters)), $filters);
    }

    /**
     * Every log row the table currently matches (same search, filters and sort, no paging) as CSV or XLSX.
     * The before/after snapshots stay out: they are a per-row drill-down.
     *
     * @param  TableFilters  $filters
     */
    public function export(array $filters, string $format): StreamedResponse
    {
        $query = $this->operatorLogTableQuery
            ->handle($this->queryFilters($filters));
        $columns = [
            'messages.log.operator.columns.when' => fn (OperatorLog $log): mixed => $log->created_at,
            'messages.log.operator.columns.operator' => fn (OperatorLog $log): ?string => $this->operatorName($log),
            'messages.log.operator.columns.ip' => fn (OperatorLog $log): ?string => $log->ip,
            'messages.log.operator.columns.event' => fn (OperatorLog $log): string => $log->event,
            'messages.log.operator.columns.subject' => fn (OperatorLog $log): ?string => $this->subjectText($log),
        ];

        return $this->tableExportService
            ->download(self::SLUG, $query, $columns, $format);
    }

    /**
     * The filters of the table query: the picked days (`date_from` / `date_to`, days of the display timezone)
     * become the storage-timezone bounds `created_from` (first moment of the first day) and `created_before`
     * (first moment after the last day).
     *
     * @param  array<string, mixed>  $filters
     * @return array{search?: string|null, event?: string|null, operator_id?: int|null, created_from?: string|null, created_before?: string|null, sortColumn?: string|null, sortDir?: string|null}
     */
    private function queryFilters(array $filters): array
    {
        $from = $filters['date_from'] ?? null;
        $to = $filters['date_to'] ?? null;
        $search = $filters['search'] ?? null;
        $event = $filters['event'] ?? null;
        $operatorId = $filters['operator_id'] ?? null;
        $sortColumn = $filters['sortColumn'] ?? null;
        $sortDir = $filters['sortDir'] ?? null;

        return [
            'search' => is_string($search) ? $search : null,
            'event' => is_string($event) ? $event : null,
            'operator_id' => is_int($operatorId) ? $operatorId : null,
            'created_from' => is_string($from) && $from !== '' ? $this->displayTimezoneService
                ->dayBounds($from)[0] : null,
            'created_before' => is_string($to) && $to !== '' ? $this->displayTimezoneService
                ->dayBounds($to)[1] : null,
            'sortColumn' => is_string($sortColumn) ? $sortColumn : null,
            'sortDir' => is_string($sortDir) ? $sortDir : null,
        ];
    }

    /**
     * One row of the operator log table JSON, carrying everything the detail drawer shows.
     *
     * @return TableRow
     */
    private function tableRow(OperatorLog $log): array
    {
        $operator = $log->operator;

        return [
            'id' => $log->id,
            'created_at' => $this->displayTimezoneService
                ->format($log->created_at),
            'event' => $log->event,
            'ip' => $log->ip,
            'user_agent' => $log->user_agent,
            ...UserAgent::parse($log->user_agent),
            'operator' => $operator === null ? null : [
                'id' => $operator->id,
                'username' => $operator->username,
                'fullname' => $operator->fullname,
            ],
            'subject' => $log->subject_type === null ? null : [
                'type' => $log->subject_type,
                'name' => class_basename($log->subject_type),
                'id' => $log->subject_id,
            ],
            'changes' => $this->changes($log->before, $log->after, $this->datetimeAttributes($log->subject_type)),
            'context' => $log->context === null || $log->context->count() === 0 ? null : $this->json($log->context->getArrayCopy(), true),
        ];
    }

    /**
     * The before/after snapshots side by side, one line per attribute in the order they were logged. A side
     * without the attribute is null; values are shown as text (JSON for arrays), date-time attributes in the
     * display timezone.
     *
     * @param  ArrayObject<string, mixed>|null  $before
     * @param  ArrayObject<string, mixed>|null  $after
     * @param  list<string>  $datetimes
     * @return list<Change>
     */
    private function changes(?ArrayObject $before, ?ArrayObject $after, array $datetimes): array
    {
        $old = $this->displayTimezoneService
            ->displaySnapshot($before?->getArrayCopy() ?? [], $datetimes);
        $new = $this->displayTimezoneService
            ->displaySnapshot($after?->getArrayCopy() ?? [], $datetimes);
        $changes = [];

        foreach (array_keys($old + $new) as $field) {
            $beforeText = array_key_exists($field, $old) ? $this->text($old[$field]) : null;
            $afterText = array_key_exists($field, $new) ? $this->text($new[$field]) : null;

            $changes[] = ['field' => (string) $field, 'before' => $beforeText, 'after' => $afterText, 'changed' => $beforeText !== $afterText];
        }

        return $changes;
    }

    /**
     * The date-time attributes of a subject type, none without one.
     *
     * @return list<string>
     */
    private function datetimeAttributes(?string $subjectType): array
    {
        if ($subjectType === null) {
            return [];
        }

        return $this->displayTimezoneService
            ->datetimeAttributes($subjectType);
    }

    /**
     * One snapshot value as text.
     */
    private function text(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => $this->json($value, false),
        };
    }

    /**
     * JSON text of a value, pretty-printed on request, unicode and slashes left readable.
     */
    private function json(mixed $value, bool $pretty): string
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR;

        return (string) json_encode($value, $pretty ? $flags | JSON_PRETTY_PRINT : $flags);
    }

    /**
     * The operator's full name, or the username when there is none.
     */
    private function operatorName(OperatorLog $log): ?string
    {
        $operator = $log->operator;

        return $operator === null ? null : ($operator->fullname ?: $operator->username);
    }

    /**
     * The subject as the table shows it: `Role #3`.
     */
    private function subjectText(OperatorLog $log): ?string
    {
        if ($log->subject_type === null) {
            return null;
        }

        return trim(class_basename($log->subject_type).($log->subject_id ? ' #'.$log->subject_id : ''));
    }
}
