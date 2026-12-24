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

    import ModuleGroupController from '@/frontend/wayfinder/actions/Modules/Module/Http/Controllers/ModuleGroupController';
    import { SelectElement } from '@/frontend/components/form';
    import { DataTable } from '@/frontend/components/table';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { HistorySheet, PageTitle, StatusBadge } from '@/frontend/components/page';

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
    const table = useTable<Row>({
        url: ModuleGroupController.index.url(),
        sortColumn: 'order',
        sortDir: 'asc',
        filters: { active: '' },
        filterLabels: {
            active: { label: 'common.status', format: (value) => t(String(value) === '1' ? 'common.active' : 'common.inactive') },
        },
    });

    /**
     * define variable
     *
     * The row menu is left out for operators who can neither read the history, edit nor delete, so no empty ⋯ menu shows.
     */
    const columns: TableColumn<Row>[] = [
        { key: 'label', label: 'moduleGroup.columns.label', sub: 'alias' },
        { key: 'alias', label: 'moduleGroup.columns.alias', copy: true, hidden: true },
        { key: 'modules_count', label: 'moduleGroup.columns.modules', sortable: false, align: 'right' },
        { key: 'order', label: 'moduleGroup.columns.order', align: 'right' },
        {
            key: 'active',
            label: 'moduleGroup.columns.active',
            sortable: false,
            cell: statusCell,
            text: (row) => t(row.active ? 'common.active' : 'common.inactive'),
            card: 'head',
        },
    ];
    const hasMenu = $derived(can('module-group.read') || can('module-group.update') || can('module-group.delete'));

    /** the row whose history the sheet shows, and the labels of its attributes */
    let historyRow = $state<Row | null>(null);
    let historyOpen = $state(false);
    const historyFields = $derived<Record<string, string>>({
        label: t('moduleGroup.fields.label'),
        alias: t('moduleGroup.columns.alias'),
        order: t('moduleGroup.columns.order'),
        active: t('common.status'),
    });

    /**
     * open the history sheet of a row
     */
    function openHistory(row: Row) {
        historyRow = row;
        historyOpen = true;
    }

    /**
     * whether a row's menu has any item besides its title
     */
    function hasActions(row: Row): boolean {
        return can('module-group.read') || (row.deleted_at === null && can('module-group.update')) || can('module-group.delete');
    }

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
            pin: true,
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

{#snippet statusCell({ row }: { row: { active: boolean } })}
    <StatusBadge status={row.active ? 'active' : 'inactive'} />
{/snippet}

{#snippet rowMenu({ row }: { row: Row })}
    <DropdownMenuLabel>{row.label}</DropdownMenuLabel>
    {#if hasActions(row)}
        <DropdownMenuSeparator />
    {/if}
    {#if row.deleted_at === null}
        {#if can('module-group.update')}
            <DropdownMenuItem onSelect={() => router.visit(ModuleGroupController.edit.url(row.id))}>
                <Icon name="pencil" />
                {t('common.edit')}
            </DropdownMenuItem>
        {/if}
        {#if can('module-group.read')}
            <DropdownMenuItem onSelect={() => openHistory(row)}>
                <Icon name="tabler:history" />
                {t('history.label')}
            </DropdownMenuItem>
        {/if}
        {#if can('module-group.delete')}
            {#if can('module-group.update') || can('module-group.read')}
                <DropdownMenuSeparator />
            {/if}
            <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
                <Icon name="archive" />
                {t('moduleGroup.confirm.archiveConfirm')}
            </DropdownMenuItem>
        {/if}
    {:else}
        {#if can('module-group.delete')}
            <DropdownMenuItem onSelect={() => restore(row)}>
                <Icon name="rotate-ccw" />
                {t('common.restore')}
            </DropdownMenuItem>
        {/if}
        {#if can('module-group.read')}
            <DropdownMenuItem onSelect={() => openHistory(row)}>
                <Icon name="tabler:history" />
                {t('history.label')}
            </DropdownMenuItem>
        {/if}
        {#if can('module-group.delete')}
            <DropdownMenuSeparator />
            <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
                <Icon name="trash-2" />
                {t('common.delete')}
            </DropdownMenuItem>
        {/if}
    {/if}
{/snippet}

<PageTitle title={t('moduleGroup.title')} />

<div class="crud-page module-page">
    <DataTable {table} {columns} exportable archivable numbered menu={hasMenu ? rowMenu : undefined}>
        {#snippet toolbar()}
            {#if can('module-group.create')}
                <Button size="sm" onclick={() => router.visit(ModuleGroupController.create.url())}><Icon name="plus" />{t('common.add')}</Button>
            {/if}
        {/snippet}

        {#snippet filters()}
            <SelectElement name="active" label={t('common.status')} emptyLabel={t('common.placeholderAll')} options={[{ value: 'true', label: t('common.active') }, { value: 'false', label: t('common.inactive') }]} />
        {/snippet}
    </DataTable>
    <HistorySheet bind:open={historyOpen} subject="module-group" id={historyRow?.id ?? null} label={historyRow?.label ?? ''} fields={historyFields} onrestored={() => table.reload()} />
</div>
