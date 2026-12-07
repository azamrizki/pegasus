<?php

namespace App\Actions\Dashboard;

use App\Models\Operator;
use Carbon\CarbonImmutable;

/**
 * Operators created per day, for the dashboard's signup chart.
 */
final class DailyOperatorSignups
{
    /**
     * Live operators created since the given moment, counted per calendar day. Days without a signup are
     * absent. `DATE()` reads the same on SQLite, MySQL and PostgreSQL.
     *
     * @return array<string, int> `Y-m-d` => count
     */
    public function handle(CarbonImmutable $since): array
    {
        $rows = Operator::query()
            ->toBase()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as aggregate')
            ->where('created_at', '>=', $since)
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[substr((string) $row->day, 0, 10)] = (int) $row->aggregate;
        }

        return $counts;
    }
}
