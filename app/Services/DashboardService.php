<?php

namespace App\Services;

use App\Actions\Dashboard\DailyOperatorSignups;
use App\Actions\Dashboard\DailyRecordChanges;
use App\Actions\Dashboard\DailySignIns;
use App\Actions\Dashboard\OperatorsPerRole;
use App\Actions\Dashboard\OperatorStats;
use App\Actions\Dashboard\RecentActivity;
use App\Models\OperatorLog;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

/**
 * The dashboard: operator stats, operators per role, the recent audit feed and the signup chart.
 *
 * Stats and the role split are cached for a minute and the chart for five; the activity feed is
 * always live. "Today", "yesterday" and the chart's days are days of the operator's display timezone
 * ({@see DisplayTimezoneService}), so the stats and the chart are cached per timezone.
 *
 * @phpstan-type Stats array{total_users: int, active_users: int, blocked: int, online_now: int, new_today: int, new_yesterday: int, new_week: int}
 * @phpstan-type RoleCount array{name: string, count: int}
 * @phpstan-type ActivityItem array{id: int, event: string, subject: string|null, actor: string|null, at: string|null}
 * @phpstan-type ChartPoint array{date: string, count: int}
 * @phpstan-type Trends array{days: list<string>, total: list<int>, sign_ins: list<int>, changes: list<int>, signups: list<int>}
 */
final readonly class DashboardService
{
    /** Chart ranges and the number of days each covers, today included. */
    public const RANGES = ['7d' => 7, '30d' => 30, '90d' => 90];

    /** Range used when none is asked for. */
    public const DEFAULT_RANGE = '7d';

    /** Seconds the stats and the role split stay cached. */
    public const STATS_TTL = 60;

    /** Seconds one chart range stays cached. */
    public const CHART_TTL = 300;

    /** Days of the small charts on the stat cards, today included. */
    public const TREND_DAYS = 14;

    /** Audit rows shown in the activity feed. */
    public const ACTIVITY_LIMIT = 8;

    public function __construct(
        private OperatorStats $operatorStats,
        private OperatorsPerRole $operatorsPerRole,
        private RecentActivity $recentActivity,
        private DailyOperatorSignups $dailyOperatorSignups,
        private DailySignIns $dailySignIns,
        private DailyRecordChanges $dailyRecordChanges,
        private CacheRepository $cacheRepository,
        private DisplayTimezoneService $displayTimezoneService,
    ) {}

    /**
     * Everything the dashboard page renders on load; the chart is fetched separately.
     *
     * @return array{stats: Stats, trends: Trends, roles: list<RoleCount>, activity: list<ActivityItem>, ranges: list<string>}
     */
    public function overview(): array
    {
        return [
            'stats' => $this->stats(),
            'trends' => $this->trends(),
            'roles' => $this->roles(),
            'activity' => $this->activity(),
            'ranges' => array_keys(self::RANGES),
        ];
    }

    /**
     * Headline operator counts.
     *
     * @return Stats
     */
    public function stats(): array
    {
        $timezone = $this->displayTimezoneService
            ->timezone();
        $storageTimezone = $this->displayTimezoneService
            ->storageTimezone();

        return $this->cacheRepository
            ->remember("dashboard:stats:{$timezone}", self::STATS_TTL, function () use ($timezone, $storageTimezone): array {
                $now = CarbonImmutable::now($timezone);
                $today = $now->startOfDay();

                return $this->operatorStats
                    ->handle($now, $today, $today->subDay(), $storageTimezone);
            });
    }

    /**
     * The daily series behind the small charts on the stat cards, oldest first and today last, one value per day of
     * the display timezone ({@see self::TREND_DAYS}): live operators in total at the end of each day, operators who
     * signed in, recorded data changes and signups. Cached per timezone like the stats.
     *
     * @return Trends
     */
    public function trends(): array
    {
        $timezone = $this->displayTimezoneService
            ->timezone();
        $storageTimezone = $this->displayTimezoneService
            ->storageTimezone();
        $total = $this->stats()['total_users'];

        return $this->cacheRepository
            ->remember("dashboard:trends:{$timezone}", self::STATS_TTL, function () use ($timezone, $storageTimezone, $total): array {
                $start = CarbonImmutable::today($timezone)->subDays(self::TREND_DAYS - 1);
                $signups = $this->dailyOperatorSignups
                    ->handle($start, $storageTimezone, $timezone);
                $signIns = $this->dailySignIns
                    ->handle($start, $storageTimezone, $timezone);
                $changes = $this->dailyRecordChanges
                    ->handle($start, $storageTimezone, $timezone);
                $trends = ['days' => [], 'total' => [], 'sign_ins' => [], 'changes' => [], 'signups' => []];

                for ($day = 0; $day < self::TREND_DAYS; $day++) {
                    $date = $start->addDays($day)->format('Y-m-d');
                    $trends['days'][] = $date;
                    $trends['sign_ins'][] = $signIns[$date] ?? 0;
                    $trends['changes'][] = $changes[$date] ?? 0;
                    $trends['signups'][] = $signups[$date] ?? 0;
                }

                /** The total at the end of a day is today's total less the signups of the days after it. */
                $running = $total;

                for ($day = self::TREND_DAYS - 1; $day >= 0; $day--) {
                    $trends['total'][$day] = $running;
                    $running -= $trends['signups'][$day];
                }

                ksort($trends['total']);
                $trends['total'] = array_values($trends['total']);

                return $trends;
            });
    }

    /**
     * Operators per role, largest first.
     *
     * @return list<RoleCount>
     */
    public function roles(): array
    {
        return $this->cacheRepository
            ->remember('dashboard:roles', self::STATS_TTL, fn (): array => $this->operatorsPerRole
                ->handle());
    }

    /**
     * The newest audit events. Dates are `Y-m-d H:i:s` strings, shown as they are.
     *
     * @return list<ActivityItem>
     */
    public function activity(): array
    {
        $activity = $this->recentActivity
            ->handle(self::ACTIVITY_LIMIT)
            ->map(fn (OperatorLog $log): array => [
                'id' => $log->id,
                'event' => $log->event,
                'subject' => $log->subject_type !== null ? class_basename($log->subject_type) : null,
                'actor' => $log->operator?->fullname ?: $log->operator?->username,
                'at' => $this->displayTimezoneService
                    ->format($log->created_at),
            ])
            ->all();

        return array_values($activity);
    }

    /**
     * Operators created per day over the range, one point per day (oldest first, today last) so the
     * chart has no gaps. An unknown range falls back to {@see self::DEFAULT_RANGE}.
     *
     * @return list<ChartPoint>
     */
    public function chart(?string $range): array
    {
        $range = $range !== null && array_key_exists($range, self::RANGES) ? $range : self::DEFAULT_RANGE;
        $days = self::RANGES[$range];

        $timezone = $this->displayTimezoneService
            ->timezone();
        $storageTimezone = $this->displayTimezoneService
            ->storageTimezone();

        return $this->cacheRepository
            ->remember("dashboard:chart:{$range}:{$timezone}", self::CHART_TTL, function () use ($days, $timezone, $storageTimezone): array {
                $start = CarbonImmutable::today($timezone)->subDays($days - 1);
                $counts = $this->dailyOperatorSignups
                    ->handle($start, $storageTimezone, $timezone);
                $points = [];

                for ($day = 0; $day < $days; $day++) {
                    $date = $start->addDays($day)->format('Y-m-d');
                    $points[] = ['date' => $date, 'count' => $counts[$date] ?? 0];
                }

                return $points;
            });
    }
}
