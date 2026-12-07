<?php

namespace Modules\Notification\Actions;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the newest notifications one operator may see.
 */
final class LatestVisibleNotifications
{
    /**
     * Global notifications and those addressed to the operator, newest first.
     *
     * @return Collection<int, Notification>
     */
    public function handle(int $operatorId, int $limit): Collection
    {
        return Notification::query()
            ->visibleTo($operatorId)
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
