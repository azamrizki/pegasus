<?php

namespace Modules\Log\Actions;

use App\Models\OperatorLog;

/**
 * Reads one `updated` audit row about a single record, the entry a restore from its history goes back to.
 */
final class FindRecordHistoryEntry
{
    /**
     * The row with this id when it is an update of that record, null otherwise (another record, another event,
     * pruned).
     */
    public function handle(string $subjectType, int $subjectId, int $entryId): ?OperatorLog
    {
        return OperatorLog::query()
            ->whereKey($entryId)
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->where('event', 'updated')
            ->first();
    }
}
