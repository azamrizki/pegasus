<?php

namespace Modules\Log\Actions;

use App\Models\OperatorLog;

/**
 * Counts the audit rows about a single record, for the "History N" tab.
 */
final class CountRecordHistory
{
    /**
     * How many rows the record's timeline holds in all (the same rows {@see RecordHistoryPage} pages through).
     */
    public function handle(string $subjectType, int $subjectId): int
    {
        return OperatorLog::query()
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->whereNotIn('event', RecordHistoryPage::EXCLUDED_EVENTS)
            ->count();
    }
}
