<?php

namespace Modules\Notification\Actions;

use App\Models\NotificationRead;

/**
 * Reads which of a set of notifications an operator has read.
 */
final class ReadNotificationIds
{
    /**
     * The ids among `$notificationIds` the operator holds a read receipt for, in one query.
     *
     * @param  list<int>  $notificationIds
     * @return list<int>
     */
    public function handle(int $operatorId, array $notificationIds): array
    {
        if ($notificationIds === []) {
            return [];
        }

        $ids = NotificationRead::query()
            ->where('operator_id', $operatorId)
            ->whereIn('notification_id', $notificationIds)
            ->pluck('notification_id');

        return array_values(array_map(intval(...), $ids->all()));
    }
}
