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
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Field, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
    import { useCan } from '@/frontend/composables/useCan';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';

    import RoleController from '@/frontend/actions/Modules/Role/Http/Controllers/RoleController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import DataTable from '@/frontend/components/table/DataTable.svelte';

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
    const table = useTable<Row>({
        url: RoleController.index.url(),
        tableUrl: RoleController.table.url(),
        exportUrl: RoleController.export.url(),
        sortColumn: 'name',
        sortDir: 'asc',
        filters: { requires_2fa: '' },
    });

    /**
     * define variable
     */
    const id = $props.id();
    const permissionActions: PermissionAction[] = ['read', 'create', 'update', 'delete'];
    const columns: TableColumn<Row>[] = [
        { key: 'id', label: 'role.columns.index', cell: rowNumber },
        { key: 'name', label: 'common.name', class: 'role-name-cell' },
        { key: 'operators_count', label: 'role.columns.operators', sortable: false, class: 'role-center-cell', headClass: 'role-center-cell' },
        ...permissionActions.map((action) => ({
            key: `permissions_summary.${action}`,
            label: `role.columns.${action}`,
            sortable: false,
            class: 'role-center-cell',
            headClass: 'role-center-cell',
            cell: summary,
        })),
        { key: 'requires_2fa', label: 'role.columns.twofa', sortable: false, class: 'role-center-cell', headClass: 'role-center-cell', cell: twoFactor },
        { key: 'active', label: 'common.status', sortable: false, class: 'role-center-cell', headClass: 'role-center-cell', cell: status },
        { key: 'created_at', label: 'common.created', class: 'role-muted-cell' },
    ];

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
        });
        if (ok) router.delete(RoleController.destroy.url(row.id), { preserveScroll: true, onSuccess: () => table.reload() });
    }
</script>

{#snippet rowNumber({ index }: { index: number })}
    {(table.meta.from ?? 1) + index}
{/snippet}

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
    <DataTable {table} {columns} exportable>
        {#snippet toolbar()}
            {#if can('role.create')}
                <Button size="sm" onclick={() => router.visit(RoleController.create.url())}>
                    <Icon name="plus" />
                    {t('common.add')}
                </Button>
            {/if}
        {/snippet}
        {#snippet filters(table)}
            <Field>
                <FieldLabel for="{id}-requires-2fa">{t('role.fields.twoFactor')}</FieldLabel>
                <NativeSelect id="{id}-requires-2fa" bind:value={table.filters.requires_2fa}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    <NativeSelectOption value="1">{t('role.filter.required')}</NativeSelectOption>
                    <NativeSelectOption value="0">{t('role.filter.notRequired')}</NativeSelectOption>
                </NativeSelect>
            </Field>
        {/snippet}
        {#snippet actions({ row })}
            {#if row.manageable && can('role.update')}
                <Button size="icon-sm" variant="ghost" aria-label={t('common.edit')} onclick={() => edit(row)}>
                    <Icon name="pencil" />
                </Button>
            {/if}
            {#if row.manageable && can('role.delete')}
                <Button size="icon-sm" variant="ghost" aria-label={t('common.delete')} onclick={() => destroy(row)}>
                    <Icon name="trash-2" />
                </Button>
            {/if}
        {/snippet}
    </DataTable>
</div>
