<!--
@component
NotificationBell — the topbar bell: unread badge, a menu with the newest notifications, and the full history
drawer. Live updates arrive over Reverb (useNotifications); opening a notification marks it read and follows
its link.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { AppNotification } from '@/frontend/types/notification';

    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { followNotificationLink, useNotifications } from '@/frontend/composables/useNotifications.svelte';

    import NotificationDrawer from '@/frontend/layouts/included/NotificationDrawer.svelte';
    import NotificationItem from '@/frontend/layouts/included/NotificationItem.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const inbox = useNotifications();

    /**
     * define variable
     */
    let menuOpen = $state(false);
    let drawerOpen = $state(false);

    /**
     * mark the notification read, then follow its link when it has one
     */
    async function select(notification: AppNotification) {
        await inbox.markRead(notification.id);
        if (!notification.link) return;
        menuOpen = false;
        drawerOpen = false;
        followNotificationLink(notification.link);
    }

    /**
     * hand over from the menu to the history drawer, starting at its first page
     */
    function viewAll() {
        menuOpen = false;
        drawerOpen = true;
        void inbox.loadHistory(true);
    }
</script>

<Popover bind:open={menuOpen}>
    <PopoverTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="ghost" size="icon-sm" class="notification-bell" aria-label={t('notifications.bell')}>
                <Icon name="tabler:bell" />
                {#if inbox.hasUnread}
                    <span class="notification-bell-badge">{inbox.badge}</span>
                {/if}
            </Button>
        {/snippet}
    </PopoverTrigger>
    <PopoverContent align="end" class="notification-menu">
        <div class="notification-menu-head">
            <span class="notification-menu-title">
                {t('notifications.title')}
                {#if inbox.hasUnread}
                    <Badge variant="secondary">{inbox.unread}</Badge>
                {/if}
            </span>
            {#if inbox.hasUnread}
                <Button variant="ghost" size="sm" onclick={inbox.markAllRead}>
                    <Icon name="tabler:checks" />
                    {t('notifications.markAllRead')}
                </Button>
            {/if}
        </div>
        {#if inbox.items.length === 0}
            <p class="notification-empty">
                <Icon name="tabler:bell-off" class="notification-empty-icon" />
                {t(inbox.failed ? 'notifications.loadFailed' : 'notifications.empty')}
            </p>
        {:else}
            <div class="notification-menu-list">
                {#each inbox.items as notification (notification.id)}
                    <NotificationItem {notification} onselect={select} />
                {/each}
            </div>
        {/if}
        <button type="button" class="notification-menu-foot" onclick={viewAll}>
            {t('notifications.viewAll')}
            <Icon name="tabler:arrow-right" />
        </button>
    </PopoverContent>
</Popover>

<NotificationDrawer {inbox} bind:open={drawerOpen} onselect={select} />
