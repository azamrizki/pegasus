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

    import PermissionController from '@/frontend/actions/Modules/Permission/Http/Controllers/PermissionController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { DataTable, DataTableFilter } from '@/frontend/components/table';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';

    /**
     * define types
     */
    interface Row {
        id: number;
        name: string;
        guard_name: string;
        created_at: string | null;
    }

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const table = useTable<Row>({
        url: PermissionController.index.url(),
        tableUrl: PermissionController.table.url(),
        exportUrl: PermissionController.export.url(),
        sortColumn: 'name',
        sortDir: 'asc',
        filters: { action: '' },
        filterLabels: {
            action: { label: 'permission.fields.action', format: (value) => t(`permission.actions.${String(value)}`) },
        },
    });

    /**
     * define variable
     *
     * The row menu is left out for operators who can neither edit nor delete, so no empty ⋯ menu shows.
     */
    const id = $props.id();
    const permissionActions = ['read', 'create', 'update', 'delete'];
    const columns: TableColumn<Row>[] = [
        { key: 'name', label: 'common.name', class: 'permission-name-cell', copy: true },
        { key: 'guard_name', label: 'permission.columns.guard', hidden: true },
    ];
    const hasMenu = $derived(can('permission.update') || can('permission.delete'));

    /**
     * open the edit form of a permission
     */
    function edit(row: Row) {
        router.visit(PermissionController.edit.url(row.id));
    }

    /**
     * delete a permission once confirmed, then reload the rows
     */
    async function destroy(row: Row) {
        const ok = await confirm({
            title: t('permission.confirm.deleteTitle', { name: row.name }),
            description: t('permission.confirm.deleteDesc'),
            confirmText: t('common.delete'),
            variant: 'destructive',
            pin: true,
        });
        if (ok) router.delete(PermissionController.destroy.url(row.id), { preserveScroll: true, onSuccess: () => table.reload() });
    }
</script>

<AppHead title={t('permission.title')} />

{#snippet rowMenu({ row }: { row: Row })}
    <DropdownMenuLabel>{row.name}</DropdownMenuLabel>
    <DropdownMenuSeparator />
    {#if can('permission.update')}
        <DropdownMenuItem onSelect={() => edit(row)}>
            <Icon name="pencil" />
            {t('common.edit')}
        </DropdownMenuItem>
    {/if}
    {#if can('permission.delete')}
        {#if can('permission.update')}
            <DropdownMenuSeparator />
        {/if}
        <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
            <Icon name="trash-2" />
            {t('common.delete')}
        </DropdownMenuItem>
    {/if}
{/snippet}

<div class="permission-page">
    <DataTable {table} {columns} exportable numbered menu={hasMenu ? rowMenu : undefined}>
        {#snippet toolbar()}
            {#if can('permission.create')}
                <Button size="sm" onclick={() => router.visit(PermissionController.create.url())}>
                    <Icon name="plus" />
                    {t('common.add')}
                </Button>
            {/if}
        {/snippet}
        {#snippet filters(table)}
            <DataTableFilter label="permission.fields.action" name="action" for="{id}-action">
                <NativeSelect id="{id}-action" bind:value={table.filters.action}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    {#each permissionActions as action (action)}
                        <NativeSelectOption value={action}>{t(`permission.actions.${action}`)}</NativeSelectOption>
                    {/each}
                </NativeSelect>
            </DataTableFilter>
        {/snippet}
    </DataTable>
</div>
