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

    import ModuleController from '@/frontend/wayfinder/actions/Modules/Module/Http/Controllers/ModuleController';
    import { SelectElement } from '@/frontend/components/form';
    import { DataTable } from '@/frontend/components/table';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { HistorySheet, PageTitle, StatusBadge } from '@/frontend/components/page';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const table = useTable<Row>({
        url: ModuleController.index.url(),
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
        { key: 'label', label: 'module.columns.label', sub: 'name' },
        { key: 'name', label: 'module.columns.name', copy: true, hidden: true },
        { key: 'icon', label: 'module.columns.icon', sortable: false, cell: iconCell },
        {
            key: 'group',
            label: 'module.columns.group',
            sortable: false,
            cell: placementCell,
            text: (row) => row.group?.label ?? row.parent?.label ?? '',
        },
        { key: 'url', label: 'module.columns.url', class: 'module-table-url', copy: true, hideOnMobile: true },
        { key: 'order', label: 'module.columns.order', align: 'right' },
        {
            key: 'active',
            label: 'module.columns.active',
            sortable: false,
            cell: statusCell,
            text: (row) => t(row.active ? 'common.active' : 'common.inactive'),
            card: 'head',
        },
    ];
    const hasMenu = $derived(can('module.read') || can('module.update') || can('module.delete'));

    /** the row whose history the sheet shows, and the labels of its attributes */
    let historyRow = $state<Row | null>(null);
    let historyOpen = $state(false);
    const historyFields = $derived<Record<string, string>>({
        label: t('module.fields.label'),
        name: t('module.fields.name'),
        icon: t('module.fields.icon'),
        url: t('module.fields.url'),
        route_name: t('module.fields.routeName'),
        permission: t('module.fields.permission'),
        parent_id: t('module.fields.parent'),
        module_groups_id: t('module.fields.group'),
        external: t('module.fields.external'),
        order: t('module.columns.order'),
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
        return can('module.read') || (row.deleted_at === null && can('module.update')) || can('module.delete');
    }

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
            pin: true,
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

{#snippet statusCell({ row }: { row: Row })}
    <StatusBadge status={row.active ? 'active' : 'inactive'} />
{/snippet}

{#snippet rowMenu({ row }: { row: Row })}
    <DropdownMenuLabel>{row.label}</DropdownMenuLabel>
    {#if hasActions(row)}
        <DropdownMenuSeparator />
    {/if}
    {#if row.deleted_at === null}
        {#if can('module.update')}
            <DropdownMenuItem onSelect={() => router.visit(ModuleController.edit.url(row.id))}>
                <Icon name="pencil" />
                {t('common.edit')}
            </DropdownMenuItem>
        {/if}
        {#if can('module.read')}
            <DropdownMenuItem onSelect={() => openHistory(row)}>
                <Icon name="tabler:history" />
                {t('history.label')}
            </DropdownMenuItem>
        {/if}
        {#if can('module.delete')}
            {#if can('module.update') || can('module.read')}
                <DropdownMenuSeparator />
            {/if}
            <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
                <Icon name="archive" />
                {t('module.confirm.archiveConfirm')}
            </DropdownMenuItem>
        {/if}
    {:else}
        {#if can('module.delete')}
            <DropdownMenuItem onSelect={() => restore(row)}>
                <Icon name="rotate-ccw" />
                {t('common.restore')}
            </DropdownMenuItem>
        {/if}
        {#if can('module.read')}
            <DropdownMenuItem onSelect={() => openHistory(row)}>
                <Icon name="tabler:history" />
                {t('history.label')}
            </DropdownMenuItem>
        {/if}
        {#if can('module.delete')}
            <DropdownMenuSeparator />
            <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
                <Icon name="trash-2" />
                {t('common.delete')}
            </DropdownMenuItem>
        {/if}
    {/if}
{/snippet}

<PageTitle title={t('module.title')} />

<div class="crud-page module-page">
    <DataTable {table} {columns} exportable archivable numbered menu={hasMenu ? rowMenu : undefined}>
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

        {#snippet filters()}
            <SelectElement name="active" label={t('common.status')} emptyLabel={t('common.placeholderAll')} options={[{ value: 'true', label: t('common.active') }, { value: 'false', label: t('common.inactive') }]} />
        {/snippet}
    </DataTable>
    <HistorySheet bind:open={historyOpen} subject="module" id={historyRow?.id ?? null} label={historyRow?.label ?? ''} fields={historyFields} onrestored={() => table.reload()} />
</div>
