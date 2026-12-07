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
        private readonly NotificationInboxService $inbox,
    ) {}

    /**
     * The newest notifications for the bell and the unread count.
     */
    public function index(#[CurrentUser] Operator $operator): JsonResponse
    {
        return response()->json($this->inbox->latest($operator));
    }

    /**
     * One page of the history drawer.
     */
    public function feed(NotificationFeedRequest $request, #[CurrentUser] Operator $operator): JsonResponse
    {
        return response()->json($this->inbox->feed($operator, $request->unreadOnly(), $request->perPage()));
    }

    /**
     * Mark one notification read and return the new unread count.
     *
     * @throws ModelNotFoundException<Notification> When the notification is addressed to somebody else.
     */
    public function read(Notification $notification, #[CurrentUser] Operator $operator): JsonResponse
    {
        return response()->json(['success' => true, 'unread' => $this->inbox->markRead($operator, $notification)]);
    }

    /**
     * Mark everything the operator may see as read.
     */
    public function readAll(#[CurrentUser] Operator $operator): JsonResponse
    {
        return response()->json(['success' => true, 'marked' => $this->inbox->markAllRead($operator), 'unread' => 0]);
    }
}
