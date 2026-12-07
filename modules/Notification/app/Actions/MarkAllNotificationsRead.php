<?php

namespace Modules\Notification\Actions;

use App\Models\Notification;
use App\Models\NotificationRead;

/**
 * Writes a read receipt for everything an operator has still to read.
 */
final class MarkAllNotificationsRead
{
    /**
     * Mark every notification the operator may see as read; returns how many receipts were written.
     */
    public function handle(int $operatorId): int
    {
        $now = now();

        $rows = Notification::query()
            ->visibleTo($operatorId)
            ->unreadBy($operatorId)
            ->pluck('id')
            ->map(fn (mixed $id): array => ['notification_id' => (int) $id, 'operator_id' => $operatorId, 'read_at' => $now])
            ->all();

        if ($rows === []) {
            return 0;
        }

        NotificationRead::query()->insertOrIgnore(array_values($rows));

        return count($rows);
    }
}
