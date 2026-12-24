<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Pushes a freshly created notification to the sessions that may see it, so
 * the bell badge updates without polling.
 *
 * Global notifications go out on the private `notifications` channel (every
 * authenticated operator is authorized for it); targeted ones go only to
 * `notifications.operator.{id}`, so a message addressed to one operator never
 * reaches anybody else's socket. Both channels are authorized in
 * `routes/channels.php`.
 *
 * Broadcasts synchronously (ShouldBroadcastNow): a notification is small and
 * must not wait behind a queue backlog to be seen.
 */
class NotificationCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Notification $notification) {}

    /**
     * The private channel the notification is delivered on.
     */
    public function broadcastOn(): PrivateChannel
    {
        return $this->notification->target === Notification::TARGET_OPERATOR
            ? new PrivateChannel("notifications.operator.{$this->notification->operator_id}")
            : new PrivateChannel('notifications');
    }

    /**
     * Custom event name the client listens for (Echo: `.notification.created`).
     */
    public function broadcastAs(): string
    {
        return 'notification.created';
    }

    /**
     * The payload delivered to subscribers: freshly created, so never read. It reaches operators with different
     * display timezones at once, so `created_at` is ISO-8601 with its offset and each browser formats it in its
     * operator's own timezone, instead of the `Y-m-d H:i:s` text of the sender's.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            ...$this->notification->toPayload(read: false),
            'created_at' => $this->notification->created_at?->toIso8601String(),
        ];
    }
}
