<?php

namespace Modules\Notification\Actions;

use App\Models\Notification;

/**
 * Removes a notification.
 */
final class DeleteNotification
{
    /**
     * Delete the notification; its read receipts go with it (cascade).
     */
    public function handle(Notification $notification): void
    {
        $notification->delete();
    }
}
