<?php

namespace App\Services;

use App\Actions\Dashboard\DailyOperatorSignups;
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
 * always live.
 *
 * @phpstan-type Stats array{total_users: int, active_users: int, blocked: int, online_now: int, new_today: int, new_yesterday: int, new_week: int}
 * @phpstan-type RoleCount array{name: string, count: int}
 * @phpstan-type ActivityItem array{id: int, event: string, subject: string|null, actor: string|null, at: string|null}
 * @phpstan-type ChartPoint array{date: string, count: int}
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

    /** Audit rows shown in the activity feed. */
    public const ACTIVITY_LIMIT = 8;

    public function __construct(
        private OperatorStats $operatorStats,
        private OperatorsPerRole $operatorsPerRole,
        private RecentActivity $recentActivity,
        private DailyOperatorSignups $dailyOperatorSignups,
        private CacheRepository $cacheRepository,
    ) {}

    /**
     * Everything the dashboard page renders on load; the chart is fetched separately.
     *
     * @return array{stats: Stats, roles: list<RoleCount>, activity: list<ActivityItem>, ranges: list<string>}
     */
    public function overview(): array
    {
        return [
            'stats' => $this->stats(),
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
        return $this->cacheRepository
            ->remember('dashboard:stats', self::STATS_TTL, fn (): array => $this->operatorStats
                ->handle(CarbonImmutable::now()));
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
                'at' => $log->created_at?->format('Y-m-d H:i:s'),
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

        return $this->cacheRepository
            ->remember("dashboard:chart:{$range}", self::CHART_TTL, function () use ($days): array {
                $start = CarbonImmutable::today()->subDays($days - 1);
                $counts = $this->dailyOperatorSignups
                    ->handle($start);
                $points = [];

                for ($day = 0; $day < $days; $day++) {
                    $date = $start->addDays($day)->format('Y-m-d');
                    $points[] = ['date' => $date, 'count' => $counts[$date] ?? 0];
                }

                return $points;
            });
    }
}
