<?php

namespace Modules\Log\Actions;

use App\Models\OperatorLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reads one page of the audit rows about a single record, newest first, for its history timeline.
 */
final class RecordHistoryPage
{
    /**
     * Sign-in events name the operator as their subject but describe a session, not a change to the record.
     */
    public const EXCLUDED_EVENTS = ['login', 'logout', 'login_failed'];

    /**
     * Up to `$limit` rows about the record with an id below `$before` (all when null), newest first, each with its
     * operator (archived ones included). The record itself is not loaded, so a deleted record keeps its history.
     * Served by the `(subject_type, subject_id, id)` index: equality on the subject, then a backward scan on id.
     *
     * @return Collection<int, OperatorLog>
     */
    public function handle(string $subjectType, int $subjectId, ?int $before, int $limit): Collection
    {
        return OperatorLog::query()
            ->with(['operator' => fn (BelongsTo $operator) => $operator->withTrashed()->select(['id', 'username', 'fullname'])])
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->whereNotIn('event', self::EXCLUDED_EVENTS)
            ->when($before, fn ($query, int $id) => $query->where('id', '<', $id))
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
