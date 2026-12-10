<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { TableColumn } from '@/frontend/composables/useTable.svelte';
    import type { NotificationRow, NotificationStats } from './partials/types';

    import { router } from '@inertiajs/svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';

    import NotificationController from '@/frontend/actions/Modules/Notification/Http/Controllers/NotificationController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { DataTable, DataTableCell, DataTableFilter } from '@/frontend/components/table';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
    import { Progress } from '@/frontend/components/ui/progress';
    import NotificationDetail from './partials/NotificationDetail.svelte';

    /**
     * define types
     */
    interface Props {
        stats: NotificationStats;
        recipients: number;
    }

    /**
     * define props
     */
    let { stats, recipients }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const table = useTable<NotificationRow>({
        url: NotificationController.index.url(),
        tableUrl: NotificationController.table.url(),
        exportUrl: NotificationController.exportMethod.url(),
        sortColumn: 'created_at',
        sortDir: 'desc',
        filters: { type: '', target: '', state: '' },
        filterLabels: {
            type: { label: 'notifications.monitor.columns.type', format: (value) => t(`notifications.type.${String(value)}`) },
            target: { label: 'notifications.monitor.columns.target', format: (value) => t(`notifications.target.${String(value)}`) },
            state: { label: 'notifications.monitor.filter.state', format: () => t('notifications.monitor.filter.unreadOnly') },
        },
    });

    /**
     * define variable
     */
    const id = $props.id();
    let detail = $state<ReturnType<typeof NotificationDetail> | null>(null);
    let refreshing = $state(false);
    const columns: TableColumn<NotificationRow>[] = [
        { key: 'created_at', label: 'notifications.monitor.columns.when', muted: true },
        { key: 'type', label: 'notifications.monitor.columns.type', align: 'center', cell: typeBadge },
        { key: 'title', label: 'notifications.monitor.columns.title', cell: titleCell },
        { key: 'target', label: 'notifications.monitor.columns.target', align: 'center', cell: targetBadge },
        { key: 'reads_count', label: 'notifications.monitor.columns.read', sortable: false, align: 'center', cell: readProgress },
    ];

    /**
     * reload the figures only (a partial reload of the page props)
     */
    function refreshStats() {
        router.reload({
            only: ['stats', 'recipients'],
            onStart: () => (refreshing = true),
            onFinish: () => (refreshing = false),
        });
    }

    /**
     * delete a notification once confirmed, then reload the rows and the figures
     */
    async function destroy(row: NotificationRow) {
        const ok = await confirm({
            title: t('notifications.confirm.deleteTitle', { title: row.title }),
            description: t('notifications.confirm.deleteDesc'),
            confirmText: t('common.delete'),
            variant: 'destructive',
            pin: true,
        });
        if (ok) router.delete(NotificationController.destroy.url(row.id), { preserveScroll: true, onSuccess: () => table.reload() });
    }
</script>

{#snippet typeBadge({ row }: { row: NotificationRow })}
    <Badge variant={row.type === 'alert' ? 'destructive' : 'secondary'}>{row.type}</Badge>
{/snippet}

{#snippet titleCell({ row }: { row: NotificationRow })}
    <DataTableCell class="notification-title-cell" value={row.title} sub={row.description} strong />
{/snippet}

{#snippet targetBadge({ row }: { row: NotificationRow })}
    <Badge variant={row.target === 'global' ? 'secondary' : 'outline'}>
        {row.target === 'global' ? t('notifications.target.global') : (row.recipient ?? '—')}
    </Badge>
{/snippet}

{#snippet readProgress({ row }: { row: NotificationRow })}
    {@const read = Math.min(row.reads_count, row.audience)}
    <span class="notification-read" data-complete={row.audience > 0 && read >= row.audience ? '' : undefined}>
        {read} / {row.audience}
    </span>
{/snippet}

<AppHead title={t('notifications.title')} />

<div class="notification-page">
    <div class="notification-stat-grid">
        <Card>
            <CardContent>
                <p class="notification-stat-label">{t('notifications.monitor.stats.total')}</p>
                <p class="notification-stat-value">{stats.total}</p>
                <p class="notification-stat-hint">{t('notifications.monitor.stats.last24h')}: {stats.last_24h}</p>
            </CardContent>
        </Card>
        <Card>
            <CardContent>
                <p class="notification-stat-label">{t('notifications.monitor.stats.readRate')}</p>
                <p class="notification-stat-value">{stats.global_read_rate}%</p>
                <p class="notification-stat-hint">{stats.global_reads} / {stats.global_deliveries}</p>
            </CardContent>
        </Card>
        <Card>
            <CardContent>
                <p class="notification-stat-label">{t('notifications.monitor.stats.fullyRead')}</p>
                <p class="notification-stat-value">{stats.global_fully_read}</p>
                <p class="notification-stat-hint">{t('notifications.monitor.stats.globalTotal')}: {stats.global_total}</p>
            </CardContent>
        </Card>
        <Card>
            <CardContent>
                <p class="notification-stat-label">{t('notifications.monitor.stats.operatorUnread')}</p>
                <p class="notification-stat-value">{stats.operator_unread}</p>
                <p class="notification-stat-hint">{t('notifications.monitor.stats.operatorTotal')}: {stats.operator_total}</p>
            </CardContent>
        </Card>
    </div>

    <div class="notification-panel-grid">
        <Card class="notification-panel-main">
            <CardHeader>
                <CardTitle>{t('notifications.monitor.stats.byType')}</CardTitle>
                <CardAction>
                    <Button variant="ghost" size="icon-sm" disabled={refreshing} aria-label={t('notifications.monitor.refresh')} onclick={refreshStats}>
                        <Icon name="tabler:refresh" class={[{ 'animate-spin': refreshing }]} />
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent class="notification-breakdown">
                {#each stats.by_type as row (row.type)}
                    <div class="notification-breakdown-row">
                        <Badge variant={row.type === 'alert' ? 'destructive' : 'secondary'}>{row.type}</Badge>
                        <span class="notification-breakdown-value">{row.count}</span>
                    </div>
                {/each}
                <div class="notification-breakdown-row">
                    <span>{t('notifications.monitor.stats.globalPending')}</span>
                    <span class="notification-breakdown-value">{stats.global_pending}</span>
                </div>
            </CardContent>
        </Card>
        <Card>
            <CardHeader>
                <CardTitle>{t('notifications.monitor.stats.recipients')}</CardTitle>
            </CardHeader>
            <CardContent class="notification-breakdown">
                <div class="notification-breakdown-row">
                    <span>{t('notifications.monitor.stats.recipients')}</span>
                    <span class="notification-breakdown-value">{recipients}</span>
                </div>
                <div class="notification-breakdown-row">
                    <span>{t('notifications.monitor.stats.globalTotal')}</span>
                    <span class="notification-breakdown-value">{stats.global_total}</span>
                </div>
                <div class="notification-breakdown-row">
                    <span>{t('notifications.monitor.stats.operatorTotal')}</span>
                    <span class="notification-breakdown-value">{stats.operator_read} / {stats.operator_total}</span>
                </div>
                <Progress value={stats.global_read_rate} />
            </CardContent>
        </Card>
    </div>

    <DataTable {table} {columns} exportable>
        {#snippet toolbar()}
            {#if can('notification.create')}
                <Button size="sm" onclick={() => router.visit(NotificationController.create.url())}>
                    <Icon name="send" />
                    {t('notifications.send')}
                </Button>
            {/if}
        {/snippet}
        {#snippet filters(table)}
            <DataTableFilter label="notifications.monitor.columns.type" name="type" for="{id}-type">
                <NativeSelect id="{id}-type" bind:value={table.filters.type}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    <NativeSelectOption value="alert">{t('notifications.type.alert')}</NativeSelectOption>
                    <NativeSelectOption value="info">{t('notifications.type.info')}</NativeSelectOption>
                </NativeSelect>
            </DataTableFilter>
            <DataTableFilter label="notifications.monitor.columns.target" name="target" for="{id}-target">
                <NativeSelect id="{id}-target" bind:value={table.filters.target}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    <NativeSelectOption value="global">{t('notifications.target.global')}</NativeSelectOption>
                    <NativeSelectOption value="operator">{t('notifications.target.operator')}</NativeSelectOption>
                </NativeSelect>
            </DataTableFilter>
            <DataTableFilter label="notifications.monitor.filter.state" name="state" for="{id}-state">
                <NativeSelect id="{id}-state" bind:value={table.filters.state}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    <NativeSelectOption value="unread">{t('notifications.monitor.filter.unreadOnly')}</NativeSelectOption>
                </NativeSelect>
            </DataTableFilter>
        {/snippet}
        {#snippet menu({ row })}
            <DropdownMenuLabel class="notification-menu-label">{row.title}</DropdownMenuLabel>
            <DropdownMenuItem onSelect={() => detail?.show(row.id)}>
                <Icon name="tabler:eye" />
                {t('common.view')}
            </DropdownMenuItem>
            {#if can('notification.delete')}
                <DropdownMenuSeparator />
                <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
                    <Icon name="trash-2" />
                    {t('common.delete')}
                </DropdownMenuItem>
            {/if}
        {/snippet}
    </DataTable>
</div>

<NotificationDetail bind:this={detail} />
