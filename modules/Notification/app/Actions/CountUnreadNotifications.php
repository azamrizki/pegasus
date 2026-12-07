<?php

namespace Modules\Notification\Actions;

use App\Models\Notification;

/**
 * Counts what an operator has still to read.
 */
final class CountUnreadNotifications
{
    /**
     * Notifications the operator may see and holds no read receipt for.
     */
    public function handle(int $operatorId): int
    {
        return Notification::query()->visibleTo($operatorId)->unreadBy($operatorId)->count();
    }
}
