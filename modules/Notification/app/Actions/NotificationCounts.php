<?php

namespace Modules\Notification\Actions;

use App\Models\Notification;
use App\Models\NotificationRead;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reads the raw delivery figures of the monitoring panel.
 */
final class NotificationCounts
{
    /**
     * Counts of notifications and read receipts. A global notification counts as fully read once it has
     * `$recipients` receipts; a targeted one is unread while its recipient has no receipt.
     *
     * @return array{global_total: int, operator_total: int, global_reads: int, global_fully_read: int, operator_unread: int, since: int, by_type: list<array{type: string, count: int}>}
     */
    public function handle(int $recipients, CarbonInterface $since): array
    {
        $byType = Notification::query()
            ->toBase()
            ->selectRaw('type, count(*) as aggregate')
            ->groupBy('type')
            ->orderByDesc('aggregate')
            ->orderBy('type')
            ->get()
            ->map(fn (object $row): array => [
                'type' => is_string($row->type ?? null) ? $row->type : '',
                'count' => is_numeric($row->aggregate ?? null) ? (int) $row->aggregate : 0,
            ]);

        return [
            'global_total' => Notification::query()->where('target', Notification::TARGET_GLOBAL)->count(),
            'operator_total' => Notification::query()->where('target', Notification::TARGET_OPERATOR)->count(),
            'global_reads' => NotificationRead::query()
                ->whereHas('notification', fn (Builder $query) => $query->where('target', Notification::TARGET_GLOBAL))
                ->count(),
            'global_fully_read' => $recipients === 0 ? 0 : Notification::query()
                ->where('target', Notification::TARGET_GLOBAL)
                ->has('reads', '>=', $recipients)
                ->count(),
            'operator_unread' => Notification::query()
                ->where('target', Notification::TARGET_OPERATOR)
                ->whereDoesntHave('reads', fn (Builder $query) => $query->whereColumn('notification_reads.operator_id', 'notifications.operator_id'))
                ->count(),
            'since' => Notification::query()->where('created_at', '>=', $since)->count(),
            'by_type' => array_values($byType->all()),
        ];
    }
}
