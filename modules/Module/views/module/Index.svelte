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
    import type { ModuleRow as Row } from './types';

    import { router } from '@inertiajs/svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';
    import { toIconName } from '@/frontend/utils/icon';

    import ModuleController from '@/frontend/actions/Modules/Module/Http/Controllers/ModuleController';
    import DataTable from '@/frontend/components/table/DataTable.svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const table = useTable<Row>({ url: ModuleController.index.url(), sortColumn: 'order', sortDir: 'asc', filters: { active: '' } });

    /**
     * define variable
     */
    const columns: TableColumn<Row>[] = [
        { key: 'id', label: '#', class: 'module-table-id' },
        { key: 'label', label: 'module.columns.label', class: 'font-medium' },
        { key: 'name', label: 'module.columns.name', class: 'text-muted-foreground' },
        { key: 'icon', label: 'module.columns.icon', sortable: false, cell: iconCell },
        { key: 'group', label: 'module.columns.group', sortable: false, cell: placementCell },
        { key: 'url', label: 'module.columns.url', cell: urlCell, hideOnMobile: true },
        { key: 'order', label: 'module.columns.order', class: 'text-center', headClass: 'text-center' },
        { key: 'active', label: 'module.columns.active', sortable: false, cell: statusCell },
    ];

    /**
     * archive a live entry, or permanently delete an archived one, after confirmation
     */
    async function destroy(row: Row) {
        const archived = row.deleted_at !== null;
        const ok = await confirm({
            title: t(archived ? 'module.confirm.deleteTitle' : 'module.confirm.archiveTitle'),
            description: t(archived ? 'module.confirm.deleteDescription' : 'module.confirm.archiveDescription'),
            confirmText: t(archived ? 'common.delete' : 'module.confirm.archiveConfirm'),
            variant: 'destructive',
        });
        if (!ok) return;
        router.delete(ModuleController.destroy.url(row.id), { preserveScroll: true, onSuccess: () => table.reload() });
    }

    /**
     * bring an archived entry back
     */
    function restore(row: Row) {
        router.patch(ModuleController.restore.url(row.id), {}, { preserveScroll: true, onSuccess: () => table.reload() });
    }
</script>

{#snippet iconCell({ row }: { row: Row })}
    {#if row.icon}
        <span class="module-table-icon">
            <Icon name={toIconName(row.icon)} />
            {row.icon}
        </span>
    {:else}
        <span class="data-table-blank">—</span>
    {/if}
{/snippet}

{#snippet placementCell({ row }: { row: Row })}
    {#if row.group}
        {row.group.label}
    {:else if row.parent}
        <span class="module-table-muted">{t('module.columns.under', { label: row.parent.label })}</span>
    {:else}
        <span class="data-table-blank">—</span>
    {/if}
{/snippet}

{#snippet urlCell({ row }: { row: Row })}
    {#if row.url}
        <code class="module-table-url">{row.url}</code>
    {:else}
        <span class="data-table-blank">—</span>
    {/if}
{/snippet}

{#snippet statusCell({ row }: { row: Row })}
    <Badge variant={row.active ? 'secondary' : 'outline'}>{t(row.active ? 'common.active' : 'common.inactive')}</Badge>
{/snippet}

<svelte:head>
    <title>{t('module.title')}</title>
</svelte:head>

<div class="crud-page module-page">
    <DataTable {table} {columns} exportable archivable>
        {#snippet toolbar()}
            {#if can('module.update')}
                <Button size="sm" variant="outline" onclick={() => router.visit(ModuleController.sort.url())}>
                    <Icon name="tabler:arrows-sort" />{t('module.actions.sort')}
                </Button>
            {/if}
            {#if can('module.create')}
                <Button size="sm" onclick={() => router.visit(ModuleController.create.url())}><Icon name="plus" />{t('common.add')}</Button>
            {/if}
        {/snippet}

        {#snippet filters(table)}
            <NativeSelect bind:value={table.filters.active} aria-label={t('common.status')}>
                <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                <NativeSelectOption value="1">{t('common.active')}</NativeSelectOption>
                <NativeSelectOption value="0">{t('common.inactive')}</NativeSelectOption>
            </NativeSelect>
        {/snippet}

        {#snippet actions({ row })}
            <div class="module-table-actions">
                {#if row.deleted_at === null && can('module.update')}
                    <Button size="icon-sm" variant="ghost" aria-label={t('common.edit')} onclick={() => router.visit(ModuleController.edit.url(row.id))}>
                        <Icon name="pencil" />
                    </Button>
                {/if}
                {#if row.deleted_at !== null && can('module.delete')}
                    <Button size="icon-sm" variant="ghost" aria-label={t('common.restore')} onclick={() => restore(row)}>
                        <Icon name="rotate-ccw" />
                    </Button>
                {/if}
                {#if can('module.delete')}
                    <Button size="icon-sm" variant="ghost" aria-label={t('common.delete')} onclick={() => destroy(row)}>
                        <Icon name="trash-2" />
                    </Button>
                {/if}
            </div>
        {/snippet}
    </DataTable>
</div>
