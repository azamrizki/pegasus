/**
 * define import
 */
import type {
    AppNotification,
    NotificationFeedResponse,
    NotificationFilter,
    NotificationLatestResponse,
} from '@/frontend/types/app/notification';

import { page, router } from '@inertiajs/svelte';
import { onMount } from 'svelte';
import { useToast } from '@/frontend/composables/useToast';
import { listenPrivate, xsrfHeaders } from '@/frontend/utils/echo';
import { formatInTimezone } from '@/frontend/lib/form/controls/dates';

import NotificationFeedController from '@/frontend/wayfinder/actions/Modules/Notification/Http/Controllers/NotificationFeedController';

/**
 * define variable
 */
const LATEST_LIMIT = 15;
const PER_PAGE = 20;
const CREATED_EVENT = '.notification.created';

/**
 * call the bell API; any failure (network, session gone, server error) throws
 */
async function request<T>(url: string, method: 'get' | 'post' = 'get'): Promise<T> {
    const response = await fetch(url, {
        method: method.toUpperCase(),
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(method === 'post' ? xsrfHeaders() : {}),
        },
        credentials: 'same-origin',
    });
    if (!response.ok) throw new Error(response.statusText);
    return (await response.json()) as T;
}

/**
 * open a notification's link: an http(s) URL with a full page load, an internal path through Inertia; anything
 * else (the server only stores those two kinds) is ignored
 */
export function followNotificationLink(link: string): void {
    if (/^https?:\/\//i.test(link)) {
        window.location.href = link;
    } else if (link.startsWith('/') && !link.startsWith('//')) {
        router.visit(link);
    }
}

/**
 * NotificationInbox — the client half of the notification library for the signed-in operator: the bell's
 * newest items, the unread count, the paged history of the drawer, and every write to read state.
 * Notifications are durable and read per operator; toasts (`useToast`) are the transient feedback of an
 * action and never come through here.
 */
export class NotificationInbox {
    items = $state<AppNotification[]>([]);
    unread = $state(0);
    loading = $state(false);
    failed = $state(false);

    history = $state<AppNotification[]>([]);
    filter = $state<NotificationFilter>('all');
    page = $state(0);
    lastPage = $state(1);
    total = $state(0);
    historyLoading = $state(false);

    readonly hasUnread = $derived(this.unread > 0);
    readonly hasMore = $derived(this.page < this.lastPage);
    /** badge text: anything past 9 collapses to "9+" */
    readonly badge = $derived(this.unread > 9 ? '9+' : String(this.unread));

    /**
     * load the bell items and the unread counter; a failure leaves the bell empty instead of breaking the layout
     */
    fetch = async (): Promise<void> => {
        this.loading = true;
        try {
            const data = await request<NotificationLatestResponse>(NotificationFeedController.index.url());
            this.items = data.items;
            this.unread = data.unread;
            this.failed = false;
        } catch {
            this.failed = true;
        } finally {
            this.loading = false;
        }
    };

    /**
     * load one page of the history: `reset` restarts at page 1 (drawer opened, filter switched), otherwise the
     * next page is appended (infinite scroll)
     */
    loadHistory = async (reset = false): Promise<void> => {
        if (this.historyLoading || (!reset && !this.hasMore)) return;

        this.historyLoading = true;
        const next = reset ? 1 : this.page + 1;
        try {
            const data = await request<NotificationFeedResponse>(
                NotificationFeedController.feed.url({ query: { page: next, perPage: PER_PAGE, filter: this.filter } }),
            );
            const known = new Set(reset ? [] : this.history.map((item) => item.id));
            this.history = reset ? data.items : [...this.history, ...data.items.filter((item) => !known.has(item.id))];
            this.page = data.page;
            this.lastPage = data.last_page;
            this.total = data.total;
            this.unread = data.unread;
        } catch {
            /** stop the infinite scroll from retrying in a loop; reopening the drawer starts over */
            this.lastPage = this.page;
            if (reset) this.history = [];
        } finally {
            this.historyLoading = false;
        }
    };

    /**
     * show everything or only what is unread, reloading the first page
     */
    setFilter = (filter: NotificationFilter): void => {
        if (this.filter === filter) return;
        this.filter = filter;
        void this.loadHistory(true);
    };

    /**
     * prepend a notification pushed over the socket; returns false for one already shown
     */
    push = (notification: AppNotification): boolean => {
        if (this.items.some((item) => item.id === notification.id)) return false;
        this.items = [notification, ...this.items].slice(0, LATEST_LIMIT);
        if (this.page > 0 && !this.history.some((item) => item.id === notification.id)) {
            this.history = [notification, ...this.history];
            this.total += 1;
        }
        if (!notification.read) this.unread += 1;
        return true;
    };

    /**
     * mark one notification read: optimistic, rolled back when the server refuses, then the server's count wins
     */
    markRead = async (id: number): Promise<void> => {
        const targets = [...this.items, ...this.history].filter((item) => item.id === id && !item.read);
        if (targets.length === 0) return;

        for (const item of targets) item.read = true;
        this.unread = Math.max(this.unread - 1, 0);

        try {
            const data = await request<{ unread: number }>(NotificationFeedController.read.url(id), 'post');
            this.unread = data.unread;
        } catch {
            for (const item of targets) item.read = false;
            this.unread += 1;
        }
    };

    /**
     * mark everything the operator may see as read
     */
    markAllRead = async (): Promise<void> => {
        if (!this.hasUnread) return;

        try {
            await request(NotificationFeedController.readAll.url(), 'post');
            for (const item of [...this.items, ...this.history]) item.read = true;
            this.unread = 0;
            /** the unread-only history is empty by definition now */
            if (this.filter === 'unread' && this.page > 0) await this.loadHistory(true);
        } catch {
            await this.fetch();
        }
    };
}

/**
 * useNotifications — the bell's inbox for the signed-in operator. Call it during component init (the persistent
 * layout's topbar): once mounted it loads the newest items and listens on the private channels of
 * routes/channels.php (`notifications` for global ones, `notifications.operator.{id}` for the operator's own),
 * prepending what arrives and toasting it. Without Reverb the bell still loads, it just does not update live.
 *
 * ```ts
 * const inbox = useNotifications();
 * inbox.unread; inbox.items; inbox.markRead(id);
 * ```
 */
export function useNotifications(): NotificationInbox {
    const inbox = new NotificationInbox();
    const toast = useToast();

    onMount(() => {
        void inbox.fetch();

        const operatorId = page.props.auth.user?.id;
        if (!operatorId) return;

        return listenPrivate<AppNotification>(
            ['notifications', `notifications.operator.${operatorId}`],
            CREATED_EVENT,
            (broadcast) => {
                /** the broadcast carries `created_at` with its offset: shown in this operator's own display timezone */
                const notification = {
                    ...broadcast,
                    created_at: broadcast.created_at
                        ? formatInTimezone(broadcast.created_at, page.props.timezone)
                        : null,
                };
                if (!inbox.push(notification)) return;
                const show = notification.type === 'alert' ? toast.warning : toast.info;
                show(notification.title, notification.description ?? undefined);
            },
        );
    });

    return inbox;
}
