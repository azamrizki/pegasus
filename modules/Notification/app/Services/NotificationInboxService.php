<?php

namespace Modules\Notification\Services;

use App\Models\Notification;
use App\Models\Operator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Modules\Notification\Actions\CountUnreadNotifications;
use Modules\Notification\Actions\LatestVisibleNotifications;
use Modules\Notification\Actions\MarkAllNotificationsRead;
use Modules\Notification\Actions\MarkNotificationRead;
use Modules\Notification\Actions\PaginateVisibleNotifications;
use Modules\Notification\Actions\ReadNotificationIds;

/**
 * The bell menu: one operator's view of the notification feed. Everything is scoped to what the operator may
 * see (global notifications and those addressed to him); the monitoring page is a separate, permission-gated
 * surface.
 *
 * @phpstan-type Payload array{id: int, type: string, icon: string, title: string, description: string|null, link: string|null, target: string, operator_id: int|null, data: array<string, mixed>|null, read: bool, created_at: string|null}
 */
final readonly class NotificationInboxService
{
    /** How many notifications the bell menu holds. */
    public const LATEST_LIMIT = 15;

    public function __construct(
        private LatestVisibleNotifications $latestVisibleNotifications,
        private PaginateVisibleNotifications $paginateVisibleNotifications,
        private ReadNotificationIds $readNotificationIds,
        private CountUnreadNotifications $countUnreadNotifications,
        private MarkNotificationRead $markNotificationRead,
        private MarkAllNotificationsRead $markAllNotificationsRead,
    ) {}

    /**
     * The newest notifications the operator may see, each with his read state, and his unread count.
     *
     * @return array{items: list<Payload>, unread: int}
     */
    public function latest(Operator $operator): array
    {
        $latest = $this->latestVisibleNotifications
            ->handle($operator->id, self::LATEST_LIMIT);
        $notifications = array_values($latest->all());

        return [
            'items' => $this->payloads($operator, $notifications),
            'unread' => $this->unreadCount($operator),
        ];
    }

    /**
     * One page of the operator's history for the "view all" drawer, optionally unread only.
     *
     * @return array{items: list<Payload>, page: int, last_page: int, total: int, unread: int}
     */
    public function feed(Operator $operator, bool $unreadOnly, int $perPage): array
    {
        $page = $this->paginateVisibleNotifications
            ->handle($operator->id, $unreadOnly, $perPage);

        return [
            'items' => $this->payloads($operator, array_values($page->getCollection()->all())),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
            'unread' => $this->unreadCount($operator),
        ];
    }

    /**
     * Mark one notification read for the operator and return his new unread count. A notification addressed
     * to somebody else is reported as missing, so its existence does not leak.
     *
     * @throws ModelNotFoundException<Notification> When the operator may not see the notification.
     */
    public function markRead(Operator $operator, Notification $notification): int
    {
        if (! $this->isVisibleTo($operator, $notification)) {
            throw (new ModelNotFoundException)->setModel(Notification::class, [$notification->id]);
        }

        $this->markNotificationRead
            ->handle($notification->id, $operator->id);

        return $this->unreadCount($operator);
    }

    /**
     * Mark everything the operator may see as read; returns how many notifications changed.
     */
    public function markAllRead(Operator $operator): int
    {
        return $this->markAllNotificationsRead
            ->handle($operator->id);
    }

    /**
     * How many notifications the operator has still to read.
     */
    public function unreadCount(Operator $operator): int
    {
        return $this->countUnreadNotifications
            ->handle($operator->id);
    }

    /**
     * Whether the notification reaches the operator: global ones reach everybody, targeted ones their recipient.
     */
    public function isVisibleTo(Operator $operator, Notification $notification): bool
    {
        return $notification->target === Notification::TARGET_GLOBAL
            || ($notification->target === Notification::TARGET_OPERATOR && $notification->operator_id === $operator->id);
    }

    /**
     * The browser shape of the notifications, with the operator's read state looked up once for all of them.
     *
     * @param  list<Notification>  $notifications
     * @return list<Payload>
     */
    private function payloads(Operator $operator, array $notifications): array
    {
        $readIds = $this->readNotificationIds
            ->handle($operator->id, array_map(fn (Notification $notification): int => $notification->id, $notifications));

        return array_map(fn (Notification $notification): array => $notification->toPayload(in_array($notification->id, $readIds, true)), $notifications);
    }
}
