<?php

namespace Modules\Notification\Actions;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Reads one page of the notification table.
 */
final class PaginateNotifications
{
    /**
     * The requested page of a notification table query.
     *
     * @param  Builder<Notification>  $query
     * @return LengthAwarePaginator<int, Notification>
     */
    public function handle(Builder $query, int $perPage): LengthAwarePaginator
    {
        return $query->paginate($perPage);
    }
}
