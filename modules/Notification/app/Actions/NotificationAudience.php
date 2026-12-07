<?php

namespace Modules\Notification\Actions;

use App\Models\Notification;
use App\Models\NotificationRead;
use App\Models\Operator;

/**
 * Reads who has and who has not read one notification.
 */
final class NotificationAudience
{
    /**
     * The notification's sender and recipient (loaded on the model), its newest read receipts with their
     * readers, the operators of its audience still without a receipt, and the full receipt count. Both lists
     * are capped at `$limit`; the count is not.
     *
     * @return array{readers: list<NotificationRead>, pending: list<Operator>, read_count: int}
     */
    public function handle(Notification $notification, int $limit): array
    {
        $notification->loadMissing(['creator:id,username,fullname', 'operator:id,username,fullname']);

        $readers = NotificationRead::query()
            ->where('notification_id', $notification->id)
            ->with('operator:id,username,fullname')
            ->orderByDesc('read_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $pending = Operator::query()
            ->active()
            ->when($notification->target === Notification::TARGET_OPERATOR, fn ($query) => $query->whereKey($notification->operator_id))
            ->whereNotIn('id', NotificationRead::query()->select('operator_id')->where('notification_id', $notification->id))
            ->orderBy('username')
            ->limit($limit)
            ->get(['id', 'username', 'fullname']);

        return [
            'readers' => array_values($readers->all()),
            'pending' => array_values($pending->all()),
            'read_count' => NotificationRead::query()->where('notification_id', $notification->id)->count(),
        ];
    }
}
