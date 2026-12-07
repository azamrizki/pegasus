<?php

namespace App\Actions\Dashboard;

use App\Models\Operator;
use Carbon\CarbonImmutable;

/**
 * Headline operator counts for the dashboard cards.
 */
final class OperatorStats
{
    /**
     * Totals over live (not archived) operators. "Online" is the status a completed sign-in sets and a
     * sign-out clears.
     *
     * @return array{total_users: int, active_users: int, blocked: int, online_now: int, new_today: int, new_yesterday: int, new_week: int}
     */
    public function handle(CarbonImmutable $now): array
    {
        $today = $now->startOfDay();

        return [
            'total_users' => Operator::query()->count(),
            'active_users' => Operator::query()->active()->count(),
            'blocked' => Operator::query()->where('blocked', true)->count(),
            'online_now' => Operator::query()->active()->where('status', 'online')->count(),
            'new_today' => Operator::query()->where('created_at', '>=', $today)->count(),
            'new_yesterday' => Operator::query()->where('created_at', '>=', $today->subDay())->where('created_at', '<', $today)->count(),
            'new_week' => Operator::query()->where('created_at', '>=', $now->subDays(7))->count(),
        ];
    }
}
