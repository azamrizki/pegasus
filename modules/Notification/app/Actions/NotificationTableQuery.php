<?php

namespace Modules\Notification\Actions;

use App\Models\Notification;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the query behind the notification DataTable and its export.
 */
final class NotificationTableQuery
{
    /** Columns the table may sort by. */
    public const SORTABLE = ['id', 'created_at', 'type', 'title', 'target'];

    /**
     * Notifications matching the filters (a missing or null one is skipped), newest first unless sorted otherwise, with their recipient and a
     * `reads_count`. `unread` keeps those somebody in the audience has still to read: a global one read by
     * fewer than `$recipients` operators, a targeted one its recipient has not opened.
     *
     * @param  array{search?: string|null, type?: string|null, target?: string|null, unread?: bool|null, sortColumn?: string|null, sortDir?: string|null}  $filters
     * @return Builder<Notification>
     */
    public function handle(array $filters, int $recipients): Builder
    {
        $query = Notification::query()
            ->with('operator:id,username,fullname')
            ->withCount('reads')
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['target'] ?? null, fn (Builder $query, string $target) => $query->where('target', $target))
            ->when($filters['unread'] ?? false, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('target', Notification::TARGET_GLOBAL)->has('reads', '<', $recipients))
                ->orWhere(fn (Builder $query) => $query->where('target', Notification::TARGET_OPERATOR)
                    ->whereDoesntHave('reads', fn (Builder $query) => $query->whereColumn('notification_reads.operator_id', 'notifications.operator_id')))))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->whereLike('title', "%{$search}%")
                ->orWhereLike('description', "%{$search}%")
                ->orWhereLike('type', "%{$search}%")));

        return TableSort::apply($query, $filters, self::SORTABLE, 'created_at', 'desc');
    }
}
