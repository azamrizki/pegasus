<?php

namespace App\Actions\Dashboard;

use App\Models\Operator;
use Carbon\CarbonImmutable;

/**
 * Operators created per day, for the dashboard's signup chart and the "New today" card.
 */
final class DailyOperatorSignups
{
    public function __construct(
        private readonly CountPerDay $countPerDay,
    ) {}

    /**
     * Live operators created since the given moment, counted per calendar day of the display timezone. Days
     * without a signup are absent.
     *
     * @return array<string, int> `Y-m-d` => count
     */
    public function handle(CarbonImmutable $since, string $storageTimezone, string $displayTimezone): array
    {
        return $this->countPerDay
            ->handle(Operator::query(), $since, $storageTimezone, $displayTimezone);
    }
}
