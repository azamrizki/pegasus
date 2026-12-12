<!--
@component
NotificationDetail — the drawer of one notification on the monitoring page: what was sent, by whom, to whom,
and who has and has not read it. The page opens it with `show(id)` (bind:this), which loads `GET /notification/{id}`.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { NotificationDetailResponse } from './types';

    import { Badge } from '@/frontend/components/ui/badge';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Progress } from '@/frontend/components/ui/progress';
    import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/frontend/components/ui/sheet';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';
    import { toIconName } from '@/frontend/utils/icon';

    import NotificationController from '@/frontend/wayfinder/actions/Modules/Notification/Http/Controllers/NotificationController';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();

    /**
     * define variable
     */
    let open = $state(false);
    let notificationId = $state<number | null>(null);
    let detail = $state.raw<NotificationDetailResponse | null>(null);
    let loading = $state(false);
    const progress = $derived.by(() => {
        const audience = detail?.notification.audience ?? 0;
        return audience > 0 ? Math.min(Math.round(((detail?.notification.read_count ?? 0) / audience) * 100), 100) : 0;
    });

    /**
     * load the receipts of the notification the drawer was opened for
     */
    async function load(id: number) {
        detail = null;
        loading = true;
        try {
            const response = await fetch(NotificationController.show.url(id), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error(response.statusText);
            detail = (await response.json()) as NotificationDetailResponse;
        } catch (error) {
            toast.error(t('common.loadFailed'), error instanceof Error && error.message ? error.message : undefined);
        } finally {
            loading = false;
        }
    }

    /**
     * define expose
     */

    /**
     * open the drawer for one notification and load its receipts
     */
    export function show(id: number) {
        notificationId = id;
        open = true;
        void load(id);
    }
</script>

<Sheet bind:open>
    <SheetContent side="right" class="notification-detail">
        <SheetHeader>
            <SheetTitle>
                {notificationId === null ? t('notifications.title') : t('notifications.monitor.detailTitle', { id: notificationId })}
            </SheetTitle>
            <SheetDescription>{detail?.notification.title ?? ''}</SheetDescription>
        </SheetHeader>

        {#if loading}
            <div class="notification-detail-loading"><Spinner /></div>
        {:else if detail}
            {@const notification = detail.notification}
            <div class="notification-detail-body">
                <dl class="notification-detail-grid">
                    <div>
                        <dt>{t('notifications.monitor.columns.when')}</dt>
                        <dd>{notification.created_at ?? '—'}</dd>
                    </div>
                    <div>
                        <dt>{t('notifications.monitor.columns.type')}</dt>
                        <dd>
                            <Badge variant={notification.type === 'alert' ? 'destructive' : 'secondary'}>
                                <Icon name={toIconName(notification.icon, 'tabler:info-circle')} />
                                {notification.type}
                            </Badge>
                        </dd>
                    </div>
                    <div class="notification-detail-wide">
                        <dt>{t('notifications.monitor.columns.title')}</dt>
                        <dd class="notification-detail-strong">{notification.title}</dd>
                    </div>
                    {#if notification.description}
                        <div class="notification-detail-wide">
                            <dt>{t('notifications.monitor.detail.description')}</dt>
                            <dd>{notification.description}</dd>
                        </div>
                    {/if}
                    {#if notification.link}
                        <div class="notification-detail-wide">
                            <dt>{t('notifications.monitor.detail.link')}</dt>
                            <dd class="notification-detail-mono">{notification.link}</dd>
                        </div>
                    {/if}
                    <div>
                        <dt>{t('notifications.monitor.columns.target')}</dt>
                        <dd>{notification.target === 'global' ? t('notifications.target.global') : (notification.recipient ?? '—')}</dd>
                    </div>
                    <div>
                        <dt>{t('notifications.monitor.detail.creator')}</dt>
                        <dd>{notification.creator ?? t('notifications.monitor.detail.system')}</dd>
                    </div>
                </dl>

                <section class="notification-detail-section">
                    <div class="notification-detail-head">
                        <span>{t('notifications.monitor.detail.progress')}</span>
                        <span class="notification-detail-muted">{notification.read_count} / {notification.audience} · {progress}%</span>
                    </div>
                    <Progress value={progress} />
                </section>

                <section class="notification-detail-section">
                    <div class="notification-detail-head">
                        <span>{t('notifications.monitor.detail.readers')}</span>
                        <span class="notification-detail-muted">{detail.readers.length}</span>
                    </div>
                    <div class="notification-detail-list">
                        {#each detail.readers as reader (reader.id)}
                            <div class="notification-detail-member">
                                <span>{reader.name}</span>
                                <span class="notification-detail-muted">{reader.read_at ?? '—'}</span>
                            </div>
                        {:else}
                            <p class="notification-detail-empty">{t('notifications.monitor.detail.noReaders')}</p>
                        {/each}
                    </div>
                </section>

                <section class="notification-detail-section">
                    <div class="notification-detail-head">
                        <span>{t('notifications.monitor.detail.pending')}</span>
                        <span class="notification-detail-muted">{detail.pending.length}</span>
                    </div>
                    <div class="notification-detail-list">
                        {#each detail.pending as operator (operator.id)}
                            <div class="notification-detail-member">
                                <span>{operator.name}</span>
                                <span class="notification-detail-muted">{operator.username}</span>
                            </div>
                        {:else}
                            <p class="notification-detail-empty">{t('notifications.monitor.detail.allRead')}</p>
                        {/each}
                    </div>
                </section>
            </div>
        {/if}
    </SheetContent>
</Sheet>
