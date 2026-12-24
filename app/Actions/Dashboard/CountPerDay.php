<?php

namespace App\Actions\Dashboard;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use stdClass;

/**
 * Counts the rows of a query per calendar day of the display timezone, by their `created_at`.
 */
final class CountPerDay
{
    /**
     * Rows created since the given moment, counted per day (`$distinctOperators`: distinct `operator_id` values per
     * day instead). Days without a row are absent.
     *
     * `created_at` holds wall-clock text in the storage timezone. When both timezones are the same, `DATE()` (the
     * same on SQLite, MySQL and PostgreSQL) gives the day. Otherwise PostgreSQL shifts it with `AT TIME ZONE`;
     * other drivers (SQLite in tests, MySQL without its timezone tables) read the rows and count them here.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return array<string, int> `Y-m-d` => count
     */
    public function handle(Builder $query, CarbonImmutable $since, string $storageTimezone, string $displayTimezone, bool $distinctOperators = false): array
    {
        $driver = $query->getModel()->getConnection()->getDriverName();
        $base = $query->toBase()
            ->where('created_at', '>=', $since->setTimezone($storageTimezone)->format('Y-m-d H:i:s'));

        if ($storageTimezone !== $displayTimezone && $driver !== 'pgsql') {
            return $this->countHere($base->orderBy('created_at')->cursor(), $storageTimezone, $displayTimezone, $distinctOperators);
        }

        $aggregate = $distinctOperators ? 'COUNT(DISTINCT operator_id)' : 'COUNT(*)';
        $rows = $storageTimezone === $displayTimezone
            ? $base->selectRaw("DATE(created_at) as day, {$aggregate} as aggregate")->groupBy('day')->orderBy('day')->get()
            : $base->selectRaw("DATE((created_at AT TIME ZONE ?) AT TIME ZONE ?) as day, {$aggregate} as aggregate", [$storageTimezone, $displayTimezone])
                ->groupBy('day')
                ->orderBy('day')
                ->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[substr((string) $row->day, 0, 10)] = (int) $row->aggregate;
        }

        return $counts;
    }

    /**
     * Count rows read one by one, each on its day in the display timezone.
     *
     * @param  iterable<stdClass>  $rows
     * @return array<string, int>
     */
    private function countHere(iterable $rows, string $storageTimezone, string $displayTimezone, bool $distinctOperators): array
    {
        $seen = [];

        foreach ($rows as $row) {
            $day = CarbonImmutable::parse((string) $row->created_at, $storageTimezone)
                ->setTimezone($displayTimezone)
                ->format('Y-m-d');
            $key = $distinctOperators ? (string) $row->operator_id : count($seen[$day] ?? []);
            $seen[$day][$key] = true;
        }

        return array_map(count(...), $seen);
    }
}
