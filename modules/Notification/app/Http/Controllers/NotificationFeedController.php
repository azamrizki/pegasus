<?php

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Operator;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Modules\Notification\Http\Requests\NotificationFeedRequest;
use Modules\Notification\Services\NotificationInboxService;

/**
 * The bell menu API: the signed-in operator's own notifications and their read state. Needs no permission;
 * NotificationInboxService scopes every read and write to what the operator may see.
 */
class NotificationFeedController extends Controller
{
    public function __construct(
        private readonly NotificationInboxService $notificationInboxService,
    ) {}

    /**
     * The newest notifications for the bell and the unread count.
     */
    public function index(#[CurrentUser] Operator $operator): JsonResponse
    {
        $latest = $this->notificationInboxService
            ->latest($operator);

        return response()->json($latest);
    }

    /**
     * One page of the history drawer.
     */
    public function feed(NotificationFeedRequest $request, #[CurrentUser] Operator $operator): JsonResponse
    {
        $feed = $this->notificationInboxService
            ->feed($operator, $request->unreadOnly(), $request->perPage());

        return response()->json($feed);
    }

    /**
     * Mark one notification read and return the new unread count.
     *
     * @throws ModelNotFoundException<Notification> When the notification is addressed to somebody else.
     */
    public function read(Notification $notification, #[CurrentUser] Operator $operator): JsonResponse
    {
        $unread = $this->notificationInboxService
            ->markRead($operator, $notification);

        return response()->json(['success' => true, 'unread' => $unread]);
    }

    /**
     * Mark everything the operator may see as read.
     */
    public function readAll(#[CurrentUser] Operator $operator): JsonResponse
    {
        $marked = $this->notificationInboxService
            ->markAllRead($operator);

        return response()->json(['success' => true, 'marked' => $marked, 'unread' => 0]);
    }
}
