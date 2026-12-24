<?php

namespace App\Actions\Dashboard;

use App\Models\OperatorLog;
use Carbon\CarbonImmutable;

/**
 * Operators who signed in per day, for the "Active users" card.
 */
final class DailySignIns
{
    public function __construct(
        private readonly CountPerDay $countPerDay,
    ) {}

    /**
     * Distinct operators with a `login` audit row since the given moment, per calendar day of the display timezone.
     * Days without a sign-in are absent.
     *
     * @return array<string, int> `Y-m-d` => count
     */
    public function handle(CarbonImmutable $since, string $storageTimezone, string $displayTimezone): array
    {
        return $this->countPerDay
            ->handle(OperatorLog::query()->where('event', 'login'), $since, $storageTimezone, $displayTimezone, distinctOperators: true);
    }
}
