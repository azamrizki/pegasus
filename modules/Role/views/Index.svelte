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
    import { useToast } from '@/frontend/composables/useToast';
    import { copyText } from '@/frontend/utils/clipboard';

    import RoleController from '@/frontend/actions/Modules/Role/Http/Controllers/RoleController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { DataTable, DataTableFilter } from '@/frontend/components/table';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';

    /**
     * define types
     */
    type PermissionAction = 'read' | 'create' | 'update' | 'delete';

    interface Row {
        id: number;
        name: string;
        requires_2fa: boolean;
        operators_count: number;
        permissions_summary: Record<PermissionAction, string>;
        active: boolean;
        manageable: boolean;
        created_at: string | null;
    }

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const toast = useToast();
    const table = useTable<Row>({
        url: RoleController.index.url(),
        tableUrl: RoleController.table.url(),
        exportUrl: RoleController.export.url(),
        sortColumn: 'name',
        sortDir: 'asc',
        filters: { requires_2fa: '' },
        filterLabels: {
            requires_2fa: {
                label: 'role.fields.twoFactor',
                format: (value) => t(value === '1' ? 'role.filter.required' : 'role.filter.notRequired'),
            },
        },
    });

    /**
     * define variable
     */
    const id = $props.id();
    const permissionActions: PermissionAction[] = ['read', 'create', 'update', 'delete'];
    const columns: TableColumn<Row>[] = [
        { key: 'name', label: 'common.name', copy: true, class: 'role-name-cell' },
        { key: 'operators_count', label: 'role.columns.operators', sortable: false, align: 'center' },
        ...permissionActions.map(
            (action): TableColumn<Row> => ({
                key: `permissions_summary.${action}`,
                label: `role.columns.${action}`,
                sortable: false,
                align: 'center',
                cell: summary,
            }),
        ),
        { key: 'requires_2fa', label: 'role.columns.twofa', sortable: false, align: 'center', cell: twoFactor },
        { key: 'active', label: 'common.status', sortable: false, align: 'center', cell: status },
        { key: 'created_at', label: 'common.created', muted: true },
    ];

    /**
     * copy a role's name to the clipboard (the menu item of a role the operator may not manage)
     */
    async function copyName(row: Row) {
        if (await copyText(row.name)) toast.success(t('table.valueCopied'));
        else toast.error(t('table.copyFailed'));
    }

    /**
     * open the edit form of a role
     */
    function edit(row: Row) {
        router.visit(RoleController.edit.url(row.id));
    }

    /**
     * delete a role once confirmed, then reload the rows
     */
    async function destroy(row: Row) {
        const ok = await confirm({
            title: t('role.confirm.deleteTitle', { name: row.name }),
            description: t('role.confirm.deleteDesc'),
            confirmText: t('common.delete'),
            variant: 'destructive',
            pin: true,
        });
        if (ok) router.delete(RoleController.destroy.url(row.id), { preserveScroll: true, onSuccess: () => table.reload() });
    }
</script>

{#snippet summary({ value }: { value: unknown })}
    {#if value === 'all'}
        <Badge variant="secondary">{t('permission.matrix.all')}</Badge>
    {:else}
        {String(value ?? '0')}
    {/if}
{/snippet}

{#snippet twoFactor({ row }: { row: Row })}
    {#if row.requires_2fa}
        <Badge variant="outline">{t('common.required')}</Badge>
    {:else}
        <span class="role-blank">—</span>
    {/if}
{/snippet}

{#snippet status({ row }: { row: Row })}
    <Badge variant={row.active ? 'secondary' : 'outline'}>{t(row.active ? 'common.active' : 'common.inactive')}</Badge>
{/snippet}

<AppHead title={t('role.title')} />

<div class="role-page">
    <DataTable {table} {columns} exportable numbered>
        {#snippet toolbar()}
            {#if can('role.create')}
                <Button size="sm" onclick={() => router.visit(RoleController.create.url())}>
                    <Icon name="plus" />
                    {t('common.add')}
                </Button>
            {/if}
        {/snippet}
        {#snippet filters(table)}
            <DataTableFilter label="role.fields.twoFactor" name="requires_2fa" for="{id}-requires-2fa">
                <NativeSelect id="{id}-requires-2fa" bind:value={table.filters.requires_2fa}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    <NativeSelectOption value="1">{t('role.filter.required')}</NativeSelectOption>
                    <NativeSelectOption value="0">{t('role.filter.notRequired')}</NativeSelectOption>
                </NativeSelect>
            </DataTableFilter>
        {/snippet}
        {#snippet menu({ row })}
            {@const editable = row.manageable && can('role.update')}
            {@const deletable = row.manageable && can('role.delete')}
            <DropdownMenuLabel>{row.name}</DropdownMenuLabel>
            <DropdownMenuSeparator />
            {#if editable}
                <DropdownMenuItem onSelect={() => edit(row)}>
                    <Icon name="pencil" />
                    {t('common.edit')}
                </DropdownMenuItem>
            {/if}
            {#if !editable && !deletable}
                <DropdownMenuItem onSelect={() => copyName(row)}>
                    <Icon name="copy" />
                    {t('table.copyValue')}
                </DropdownMenuItem>
            {/if}
            {#if deletable}
                {#if editable}
                    <DropdownMenuSeparator />
                {/if}
                <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
                    <Icon name="trash-2" />
                    {t('common.delete')}
                </DropdownMenuItem>
            {/if}
        {/snippet}
    </DataTable>
</div>
