/**
 * define types
 */
export type NotificationType = 'alert' | 'info' | (string & {});
export type NotificationTarget = 'global' | 'operator';

/**
 * A notification as the bell API and the `notification.created` broadcast send it
 * (`App\Models\Notification::toPayload()`). Dates are `Y-m-d H:i:s` strings, shown verbatim.
 */
export interface AppNotification {
    id: number;
    type: NotificationType;
    icon: string;
    title: string;
    description: string | null;
    link: string | null;
    target: NotificationTarget;
    operator_id: number | null;
    data: Record<string, unknown> | null;
    /** read state of the current operator: a global notification is read per operator */
    read: boolean;
    created_at: string | null;
}

/** `GET /api/notifications` */
export interface NotificationLatestResponse {
    items: AppNotification[];
    unread: number;
}

/** `GET /api/notifications/feed` */
export interface NotificationFeedResponse extends NotificationLatestResponse {
    page: number;
    last_page: number;
    total: number;
}

/** which part of the history the drawer shows */
export type NotificationFilter = 'all' | 'unread';
