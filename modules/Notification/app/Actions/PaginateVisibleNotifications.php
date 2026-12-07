<?php

namespace Modules\Notification\Actions;

use App\Models\Notification;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Reads one page of an operator's notification history.
 */
final class PaginateVisibleNotifications
{
    /**
     * The requested page of what the operator may see, newest first, optionally only what he has not read.
     *
     * @return LengthAwarePaginator<int, Notification>
     */
    public function handle(int $operatorId, bool $unreadOnly, int $perPage): LengthAwarePaginator
    {
        return Notification::query()
            ->visibleTo($operatorId)
            ->when($unreadOnly, fn ($query) => $query->unreadBy($operatorId))
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage);
    }
}
