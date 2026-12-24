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
    import type { RowKey, TableColumn } from '@/frontend/composables/useTable.svelte';
    import type { OperatorRow as Row } from './partials/types';
    import type { RecordStatus } from '@/frontend/components/page';

    import { page, router } from '@inertiajs/svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';
    import { useToast } from '@/frontend/composables/useToast';
    import { copyText } from '@/frontend/utils/clipboard';

    import OperatorController from '@/frontend/wayfinder/actions/Modules/Operator/Http/Controllers/OperatorController';
    import { SelectElement } from '@/frontend/components/form';
    import { DataTable } from '@/frontend/components/table';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenuItem, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { HistorySheet, PageTitle, StatusBadge } from '@/frontend/components/page';
    import { operatorHistoryFields } from './partials/history';

    /**
     * define types
     */
    interface Props {
        /** how long signing in as an operator lasts (`auth.impersonation.minutes`) */
        impersonationMinutes: number;
    }

    /**
     * define props
     */
    let { impersonationMinutes }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const toast = useToast();
    const table = useTable<Row>({
        url: OperatorController.index.url(),
        sortColumn: 'created_at',
        sortDir: 'desc',
        filters: { active: '' },
        filterLabels: {
            active: { label: 'common.status', format: (value) => t(value === '1' ? 'common.active' : 'common.inactive') },
        },
        canSelect: (row) => row.id !== page.props.auth?.user?.id && (row.can_update || row.can_delete),
        selectHint: (row) => (row.id === page.props.auth?.user?.id ? 'operator.selectSelf' : 'operator.selectNoAccess'),
    });

    /**
     * define variable
     *
     * The signed-in operator's own row can be neither selected for a bulk action nor deleted.
     */
    const currentId = $derived(page.props.auth?.user?.id ?? null);

    /** the row whose history the sheet shows */
    let historyRow = $state<Row | null>(null);
    let historyOpen = $state(false);
    const historyFields = $derived(operatorHistoryFields(t));

    const columns: TableColumn<Row>[] = [
        { key: 'username', label: 'operator.columns.username', sub: 'fullname', copy: true, class: 'operator-username' },
        { key: 'fullname', label: 'operator.columns.fullname', hidden: true },
        { key: 'roles', label: 'operator.columns.role', sortable: false, cell: roles, text: (row) => row.roles.map((role) => role.name).join(', ') },
        { key: 'email', label: 'operator.columns.email', copy: true },
        { key: 'active', label: 'operator.columns.status', sortable: false, cell: status, card: 'head' },
        { key: 'created_at', label: 'operator.columns.created', muted: true },
    ];

    /**
     * the status the table shows: archived wins over blocked, blocked over inactive
     */
    function statusOf(row: Row): RecordStatus {
        if (row.deleted_at) return 'archived';
        if (row.blocked) return 'blocked';
        return row.active ? 'active' : 'inactive';
    }

    /**
     * the row menu's items the signed-in operator may use; a row without any gets a "Copy" item instead
     */
    function rowActions(row: Row) {
        const edit = can('operator.update') && !row.deleted_at && row.can_update;
        const restorable = can('operator.delete') && Boolean(row.deleted_at);
        const removable = can('operator.delete') && row.can_delete && row.id !== currentId;
        return { edit, restorable, removable, none: !edit && !restorable && !removable };
    }

    /**
     * open the history sheet of a row
     */
    function openHistory(row: Row) {
        historyRow = row;
        historyOpen = true;
    }

    /**
     * copy a row's username to the clipboard
     */
    async function copyUsername(row: Row) {
        if (await copyText(row.username)) toast.success(t('table.valueCopied'));
        else toast.error(t('table.copyFailed'));
    }

    /**
     * sign in as a row's operator after confirmation (PIN); the server opens the dashboard as that operator
     */
    async function impersonate(row: Row) {
        const ok = await confirm({
            title: t('impersonate.confirm.title', { username: row.username }),
            description: t('impersonate.confirm.description', { name: row.fullname || row.username }),
            note: t('impersonate.confirm.note', { minutes: impersonationMinutes }),
            confirmText: t('impersonate.confirm.confirm', { username: row.username }),
            confirmIcon: 'tabler:spy',
            pin: true,
        });
        if (ok) router.post(OperatorController.impersonate.url(row.id));
    }

    /**
     * options shared by every row request: keep the scroll and reload the rows once it succeeds
     */
    function visitOptions(after?: () => void) {
        return {
            preserveScroll: true,
            onSuccess: () => {
                after?.();
                void table.reload();
            },
        };
    }

    /**
     * archive a live row, or delete an archived one permanently, after confirmation
     */
    async function destroy(row: Row) {
        const archived = Boolean(row.deleted_at);
        const ok = await confirm({
            title: t(archived ? 'operator.confirm.deleteTitle' : 'operator.confirm.archiveTitle'),
            description: t(archived ? 'operator.confirm.deleteDescription' : 'operator.confirm.archiveDescription'),
            confirmText: t(archived ? 'common.delete' : 'operator.confirm.archiveConfirm'),
            variant: 'destructive',
            pin: true,
        });
        if (ok) router.delete(OperatorController.destroy.url(row.id), visitOptions());
    }

    /**
     * bring an archived row back
     */
    function restore(row: Row) {
        router.patch(OperatorController.restore.url(row.id), {}, visitOptions());
    }

    /**
     * switch the selected rows on or off after confirmation
     */
    async function setActive(keys: RowKey[], active: boolean, clear: () => void) {
        const prefix = active ? 'operator.confirm.activate' : 'operator.confirm.deactivate';
        const ok = await confirm({
            title: t(`${prefix}Title`, { count: keys.length }),
            description: t(`${prefix}Description`),
            confirmText: t(`${prefix}Confirm`),
            pin: true,
        });
        if (ok) router.patch(OperatorController.bulk.url(), { id: keys, type: 'update', active }, visitOptions(clear));
    }

    /**
     * archive or purge the selected rows after confirmation
     */
    async function destroyMany(keys: RowKey[], clear: () => void) {
        const ok = await confirm({
            title: t('operator.confirm.bulkDeleteTitle', { count: keys.length }),
            description: t('operator.confirm.bulkDeleteDescription'),
            confirmText: t('common.delete'),
            variant: 'destructive',
            pin: true,
        });
        if (ok) router.patch(OperatorController.bulk.url(), { id: keys, type: 'delete' }, visitOptions(clear));
    }
</script>

<PageTitle title={t('operator.title')} />

{#snippet roles({ row }: { row: Row })}
    {#if row.roles.length}
        <div class="operator-roles">
            {#each row.roles as role (role.id)}
                <Badge variant="secondary">{role.name}</Badge>
            {/each}
        </div>
    {:else}
        <span class="data-table-blank">—</span>
    {/if}
{/snippet}

{#snippet status({ row }: { row: Row })}
    {@const value = statusOf(row)}
    <StatusBadge status={value} />
{/snippet}

<div class="operator-page">
    <DataTable {table} {columns} exportable archivable numbered rowLabel={(row) => row.username}>
        {#snippet toolbar()}
            {#if can('operator.create')}
                <Button size="sm" onclick={() => router.visit(OperatorController.create.url())}>
                    <Icon name="plus" />
                    {t('common.add')}
                </Button>
            {/if}
        {/snippet}
        {#snippet filters()}
            <SelectElement name="active" label={t('common.status')} emptyLabel={t('common.placeholderAll')} options={[{ value: 'true', label: t('common.active') }, { value: 'false', label: t('common.inactive') }]} />
        {/snippet}
        {#snippet bulk({ keys, clear })}
            {#if can('operator.update')}
                <Button size="sm" variant="outline" onclick={() => setActive(keys, true, clear)}>
                    <Icon name="tabler:user-check" />
                    {t('operator.actions.activate')}
                </Button>
                <Button size="sm" variant="outline" onclick={() => setActive(keys, false, clear)}>
                    <Icon name="tabler:user-off" />
                    {t('operator.actions.deactivate')}
                </Button>
            {/if}
            {#if can('operator.delete')}
                <Button size="sm" variant="destructive" onclick={() => destroyMany(keys, clear)}>
                    <Icon name="trash-2" />
                    {t('common.delete')}
                </Button>
            {/if}
        {/snippet}
        {#snippet menu({ row })}
            {@const allowed = rowActions(row)}
            {#if allowed.edit}
                <DropdownMenuItem onSelect={() => router.visit(OperatorController.edit.url(row.id))}>
                    <Icon name="pencil" />
                    {t('common.edit')}
                </DropdownMenuItem>
            {/if}
            {#if allowed.restorable}
                <DropdownMenuItem onSelect={() => restore(row)}>
                    <Icon name="rotate-ccw" />
                    {t('common.restore')}
                </DropdownMenuItem>
            {/if}
            {#if allowed.none}
                <DropdownMenuItem onSelect={() => copyUsername(row)}>
                    <Icon name="copy" />
                    {t('table.copyValue')}
                </DropdownMenuItem>
            {/if}
            {#if can('operator.read')}
                <DropdownMenuItem onSelect={() => openHistory(row)}>
                    <Icon name="tabler:history" />
                    {t('history.label')}
                </DropdownMenuItem>
            {/if}
            {#if row.impersonable}
                <DropdownMenuItem onSelect={() => impersonate(row)}>
                    <Icon name="tabler:spy" />
                    {t('impersonate.action')}
                </DropdownMenuItem>
            {/if}
            {#if allowed.removable}
                {#if allowed.edit || allowed.restorable || can('operator.read')}
                    <DropdownMenuSeparator />
                {/if}
                <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}>
                    <Icon name={row.deleted_at ? 'trash-2' : 'archive'} />
                    {t(row.deleted_at ? 'common.delete' : 'operator.confirm.archiveConfirm')}
                </DropdownMenuItem>
            {/if}
        {/snippet}
    </DataTable>
    <HistorySheet bind:open={historyOpen} subject="operator" id={historyRow?.id ?? null} label={historyRow?.username ?? ''} fields={historyFields} onrestored={() => table.reload()} />
</div>
