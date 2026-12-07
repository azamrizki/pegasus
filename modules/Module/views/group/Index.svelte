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

    import { router } from '@inertiajs/svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';

    import ModuleGroupController from '@/frontend/actions/Modules/Module/Http/Controllers/ModuleGroupController';
    import DataTable from '@/frontend/components/table/DataTable.svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';

    /**
     * define types
     */
    interface Row {
        id: number;
        alias: string;
        label: string;
        order: number;
        active: boolean;
        modules_count: number;
        deleted_at: string | null;
    }

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const table = useTable<Row>({ url: ModuleGroupController.index.url(), sortColumn: 'order', sortDir: 'asc', filters: { active: '' } });

    /**
     * define variable
     */
    const columns: TableColumn<Row>[] = [
        { key: 'id', label: '#', class: 'module-table-id' },
        { key: 'label', label: 'moduleGroup.columns.label', class: 'font-medium' },
        { key: 'alias', label: 'moduleGroup.columns.alias', class: 'text-muted-foreground' },
        { key: 'modules_count', label: 'moduleGroup.columns.modules', sortable: false, class: 'text-center', headClass: 'text-center' },
        { key: 'order', label: 'moduleGroup.columns.order', class: 'text-center', headClass: 'text-center' },
        { key: 'active', label: 'moduleGroup.columns.active', sortable: false, cell: statusCell },
    ];

    /**
     * archive a live group, or permanently delete an archived one, after confirmation
     */
    async function destroy(row: Row) {
        const archived = row.deleted_at !== null;
        const ok = await confirm({
            title: t(archived ? 'moduleGroup.confirm.deleteTitle' : 'moduleGroup.confirm.archiveTitle'),
            description: t(archived ? 'moduleGroup.confirm.deleteDescription' : 'moduleGroup.confirm.archiveDescription'),
            confirmText: t(archived ? 'common.delete' : 'moduleGroup.confirm.archiveConfirm'),
            variant: 'destructive',
        });
        if (!ok) return;
        router.delete(ModuleGroupController.destroy.url(row.id), { preserveScroll: true, onSuccess: () => table.reload() });
    }

    /**
     * bring an archived group back
     */
    function restore(row: Row) {
        router.patch(ModuleGroupController.restore.url(row.id), {}, { preserveScroll: true, onSuccess: () => table.reload() });
    }
</script>

{#snippet statusCell({ row }: { row: Row })}
    <Badge variant={row.active ? 'secondary' : 'outline'}>{t(row.active ? 'common.active' : 'common.inactive')}</Badge>
{/snippet}

<svelte:head>
    <title>{t('moduleGroup.title')}</title>
</svelte:head>

<div class="crud-page module-page">
    <DataTable {table} {columns} exportable archivable>
        {#snippet toolbar()}
            {#if can('module-group.create')}
                <Button size="sm" onclick={() => router.visit(ModuleGroupController.create.url())}><Icon name="plus" />{t('common.add')}</Button>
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
                {#if row.deleted_at === null && can('module-group.update')}
                    <Button size="icon-sm" variant="ghost" aria-label={t('common.edit')} onclick={() => router.visit(ModuleGroupController.edit.url(row.id))}>
                        <Icon name="pencil" />
                    </Button>
                {/if}
                {#if row.deleted_at !== null && can('module-group.delete')}
                    <Button size="icon-sm" variant="ghost" aria-label={t('common.restore')} onclick={() => restore(row)}>
                        <Icon name="rotate-ccw" />
                    </Button>
                {/if}
                {#if can('module-group.delete')}
                    <Button size="icon-sm" variant="ghost" aria-label={t('common.delete')} onclick={() => destroy(row)}>
                        <Icon name="trash-2" />
                    </Button>
                {/if}
            </div>
        {/snippet}
    </DataTable>
</div>
