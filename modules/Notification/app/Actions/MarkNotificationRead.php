<?php

namespace Modules\Notification\Actions;

use App\Models\NotificationRead;

/**
 * Writes one read receipt.
 */
final class MarkNotificationRead
{
    /**
     * Record that the operator read the notification; reading it again keeps the first receipt.
     */
    public function handle(int $notificationId, int $operatorId): void
    {
        NotificationRead::query()->firstOrCreate(
            ['notification_id' => $notificationId, 'operator_id' => $operatorId],
            ['read_at' => now()],
        );
    }
}
