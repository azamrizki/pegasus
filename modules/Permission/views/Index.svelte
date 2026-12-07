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
    import { Button } from '@/frontend/components/ui/button';
    import { Field, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
    import { useCan } from '@/frontend/composables/useCan';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';

    import PermissionController from '@/frontend/actions/Modules/Permission/Http/Controllers/PermissionController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import DataTable from '@/frontend/components/table/DataTable.svelte';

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
    });

    /**
     * define variable
     */
    const id = $props.id();
    const permissionActions = ['read', 'create', 'update', 'delete'];
    const columns: TableColumn<Row>[] = [
        { key: 'name', label: 'common.name', class: 'permission-name-cell' },
        { key: 'guard_name', label: 'permission.columns.guard' },
    ];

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
        });
        if (ok) router.delete(PermissionController.destroy.url(row.id), { preserveScroll: true, onSuccess: () => table.reload() });
    }
</script>

<AppHead title={t('permission.title')} />

<div class="permission-page">
    <DataTable {table} {columns} exportable>
        {#snippet toolbar()}
            {#if can('permission.create')}
                <Button size="sm" onclick={() => router.visit(PermissionController.create.url())}>
                    <Icon name="plus" />
                    {t('common.add')}
                </Button>
            {/if}
        {/snippet}
        {#snippet filters(table)}
            <Field>
                <FieldLabel for="{id}-action">{t('permission.fields.action')}</FieldLabel>
                <NativeSelect id="{id}-action" bind:value={table.filters.action}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    {#each permissionActions as action (action)}
                        <NativeSelectOption value={action}>{t(`permission.actions.${action}`)}</NativeSelectOption>
                    {/each}
                </NativeSelect>
            </Field>
        {/snippet}
        {#snippet actions({ row })}
            {#if can('permission.update')}
                <Button size="icon-sm" variant="ghost" aria-label={t('common.edit')} onclick={() => edit(row)}>
                    <Icon name="pencil" />
                </Button>
            {/if}
            {#if can('permission.delete')}
                <Button size="icon-sm" variant="ghost" aria-label={t('common.delete')} onclick={() => destroy(row)}>
                    <Icon name="trash-2" />
                </Button>
            {/if}
        {/snippet}
    </DataTable>
</div>
