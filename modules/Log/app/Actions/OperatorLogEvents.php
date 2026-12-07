<?php

namespace Modules\Log\Actions;

use App\Models\OperatorLog;

/**
 * Reads the event names present in the operator log, for the table's event filter.
 */
final class OperatorLogEvents
{
    /**
     * Every distinct event name, alphabetically.
     *
     * @return list<string>
     */
    public function handle(): array
    {
        return array_values(OperatorLog::query()
            ->distinct()
            ->orderBy('event')
            ->pluck('event')
            ->map(fn (mixed $event): string => (string) $event)
            ->all());
    }
}
