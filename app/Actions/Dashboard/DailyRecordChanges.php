<?php

namespace App\Actions\Dashboard;

use App\Models\OperatorLog;
use Carbon\CarbonImmutable;

/**
 * Recorded data changes per day, for the "Online now" card.
 */
final class DailyRecordChanges
{
    public function __construct(
        private readonly CountPerDay $countPerDay,
    ) {}

    /**
     * Audit rows of record changes (every event but the sign-in and impersonation ones) since the given moment,
     * per calendar day of the display timezone. Days without a change are absent.
     *
     * @return array<string, int> `Y-m-d` => count
     */
    public function handle(CarbonImmutable $since, string $storageTimezone, string $displayTimezone): array
    {
        return $this->countPerDay
            ->handle(OperatorLog::query()->whereNotIn('event', OperatorLog::AUTH_EVENTS), $since, $storageTimezone, $displayTimezone);
    }
}
