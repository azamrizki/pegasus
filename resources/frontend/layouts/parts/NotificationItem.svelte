<!--
@component
NotificationItem — one row of the bell menu and of the history drawer: icon tinted by type, title, description,
audience, date (verbatim from the server) and an unread dot. Clicking reports the notification to the parent.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { AppNotification } from '@/frontend/types/app/notification';

    import { Badge } from '@/frontend/components/ui/badge';
    import { Icon } from '@/frontend/components/ui/icon';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { toIconName } from '@/frontend/utils/icon';

    /**
     * define types
     */
    interface Props {
        notification: AppNotification;
        onselect: (notification: AppNotification) => void;
    }

    /**
     * define props
     */
    let { notification, onselect }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const icon = $derived(
        toIconName(notification.icon, notification.type === 'alert' ? 'tabler:alert-triangle' : 'tabler:info-circle'),
    );
</script>

<button
    type="button"
    class="notification-item"
    data-type={notification.type === 'alert' ? 'alert' : 'info'}
    data-unread={notification.read ? undefined : ''}
    onclick={() => onselect(notification)}
>
    <span class="notification-item-icon">
        <Icon name={icon} />
    </span>
    <span class="notification-item-body">
        <span class="notification-item-title">{notification.title}</span>
        {#if notification.description}
            <span class="notification-item-desc">{notification.description}</span>
        {/if}
        <span class="notification-item-meta">
            <Badge variant="outline">{t(`notifications.target.${notification.target}`)}</Badge>
            {#if notification.created_at}
                <span>{notification.created_at}</span>
            {/if}
            {#if notification.link}
                <Icon name="tabler:external-link" class="notification-item-link" />
            {/if}
        </span>
    </span>
    {#if !notification.read}
        <span class="notification-item-dot" title={t('notifications.unread')}></span>
    {/if}
</button>
