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
    import { DataTable, DataTableFilter } from '@/frontend/components/table';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';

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
     * The row menu is left out for operators who can neither edit nor delete, so no empty ⋯ menu shows.
     */
    const id = $props.id();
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
        },
    ];
    const hasMenu = $derived(can('module.update') || can('module.delete'));

    /**
     * whether a row's menu has any item besides its title
     */
    function hasActions(row: Row): boolean {
        return (row.deleted_at === null && can('module.update')) || can('module.delete');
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
    <Badge variant={row.active ? 'secondary' : 'outline'}>{t(row.active ? 'common.active' : 'common.inactive')}</Badge>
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
        {#if can('module.delete')}
            {#if can('module.update')}
                <DropdownMenuSeparator />
            {/if}
            <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
                <Icon name="archive" />
                {t('module.confirm.archiveConfirm')}
            </DropdownMenuItem>
        {/if}
    {:else if can('module.delete')}
        <DropdownMenuItem onSelect={() => restore(row)}>
            <Icon name="rotate-ccw" />
            {t('common.restore')}
        </DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
            <Icon name="trash-2" />
            {t('common.delete')}
        </DropdownMenuItem>
    {/if}
{/snippet}

<svelte:head>
    <title>{t('module.title')}</title>
</svelte:head>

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

        {#snippet filters(table)}
            <DataTableFilter label="common.status" name="active" for="{id}-active">
                <NativeSelect id="{id}-active" bind:value={table.filters.active}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    <NativeSelectOption value="1">{t('common.active')}</NativeSelectOption>
                    <NativeSelectOption value="0">{t('common.inactive')}</NativeSelectOption>
                </NativeSelect>
            </DataTableFilter>
        {/snippet}
    </DataTable>
</div>
