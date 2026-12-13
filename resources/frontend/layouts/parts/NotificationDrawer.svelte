<!--
@component
NotificationDrawer — the operator's full notification history, opened from the bell's "View all": all or unread
only, mark all read, and older pages loaded as the end of the list scrolls into view. The monitoring page link
shows only with `notification.read`.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { NotificationInbox } from '@/frontend/composables/useNotifications.svelte';
    import type { AppNotification } from '@/frontend/types/app/notification';

    import { router } from '@inertiajs/svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/frontend/components/ui/sheet';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { Tabs, TabsList, TabsTrigger } from '@/frontend/components/ui/tabs';
    import { useCan } from '@/frontend/composables/useCan';
    import { useI18n } from '@/frontend/composables/useI18n';

    import NotificationController from '@/frontend/wayfinder/actions/Modules/Notification/Http/Controllers/NotificationController';
    import NotificationItem from '@/frontend/layouts/parts/NotificationItem.svelte';

    /**
     * define types
     */
    interface Props {
        inbox: NotificationInbox;
        open?: boolean;
        onselect: (notification: AppNotification) => void;
    }

    /**
     * define props
     */
    let { inbox, open = $bindable(false), onselect }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();

    /**
     * define variable
     */
    const empty = $derived(inbox.history.length === 0 && !inbox.historyLoading && !inbox.hasMore);

    /**
     * switch between everything and unread only
     */
    function changeFilter(value: string) {
        inbox.setFilter(value === 'unread' ? 'unread' : 'all');
    }

    /**
     * load the next page once the end of the list is visible. Reading `inbox.page` re-runs the attachment after
     * every page, so a short list that still shows the sentinel keeps loading until it fills the drawer.
     */
    function loadMoreWhenVisible(node: HTMLElement) {
        void inbox.page;
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) void inbox.loadHistory();
        });
        observer.observe(node);
        return () => observer.disconnect();
    }

    /**
     * close the drawer and open the monitoring page
     */
    function openMonitoring() {
        open = false;
        router.visit(NotificationController.index.url());
    }
</script>

<Sheet bind:open>
    <SheetContent side="right" class="notification-drawer">
        <SheetHeader>
            <SheetTitle>{t('notifications.all')}</SheetTitle>
            <SheetDescription>{t('notifications.unreadCount', { count: inbox.unread })}</SheetDescription>
        </SheetHeader>

        <div class="notification-drawer-toolbar">
            <Tabs value={inbox.filter} onValueChange={changeFilter}>
                <TabsList>
                    <TabsTrigger value="all">{t('notifications.tabs.all')}</TabsTrigger>
                    <TabsTrigger value="unread">
                        {t('notifications.tabs.unread')}
                        {#if inbox.hasUnread}
                            <Badge variant="secondary">{inbox.unread}</Badge>
                        {/if}
                    </TabsTrigger>
                </TabsList>
            </Tabs>
            {#if inbox.hasUnread}
                <Button variant="ghost" size="sm" onclick={inbox.markAllRead}>
                    <Icon name="tabler:checks" />
                    {t('notifications.markAllRead')}
                </Button>
            {/if}
        </div>

        <div class="notification-drawer-list">
            {#each inbox.history as notification (notification.id)}
                <NotificationItem {notification} {onselect} />
            {/each}
            {#if empty}
                <p class="notification-empty">
                    <Icon name="tabler:bell-off" class="notification-empty-icon" />
                    {t(inbox.filter === 'unread' ? 'notifications.emptyUnread' : 'notifications.empty')}
                </p>
            {/if}
            {#if inbox.hasMore}
                <div class="notification-drawer-sentinel" {@attach loadMoreWhenVisible}></div>
            {/if}
            {#if inbox.historyLoading}
                <div class="notification-drawer-status"><Spinner /></div>
            {:else if !inbox.hasMore && inbox.history.length > 0}
                <p class="notification-drawer-status">{inbox.history.length} / {inbox.total}</p>
            {/if}
        </div>

        {#if can('notification.read')}
            <SheetFooter>
                <Button variant="outline" onclick={openMonitoring}>
                    <Icon name="tabler:chart-bar" />
                    {t('notifications.analytics')}
                </Button>
            </SheetFooter>
        {/if}
    </SheetContent>
</Sheet>
