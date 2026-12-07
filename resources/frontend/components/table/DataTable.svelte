<!--
@component
DataTable — the list view of a CRUD module: toolbar (search, filter panel, archive switch, export, page buttons),
server-side sorting and paging, row selection with a bulk bar, loading skeleton, empty state, and cards on mobile.
State and requests live in `useTable()` (composables/useTable.svelte.ts).

```svelte
<script module lang="ts">
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    import type { TableColumn } from '@/frontend/composables/useTable.svelte';

    import { router } from '@inertiajs/svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';

    import DataTable from '@/frontend/components/table/DataTable.svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';

    interface Row {
        id: number;
        username: string;
        email: string | null;
        active: boolean;
        created_at: string;
        deleted_at: string | null;
    }

    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const table = useTable<Row>({ url: '/operator', sortColumn: 'created_at', sortDir: 'desc', filters: { active: '' } });

    const columns: TableColumn<Row>[] = [
        { key: 'username', label: 'operator.columns.username', class: 'font-medium' },
        { key: 'email', label: 'operator.columns.email' },
        { key: 'active', label: 'operator.columns.status', sortable: false, cell: status },
        { key: 'created_at', label: 'operator.columns.created' },
    ];

    async function destroy(row: Row) {
        const ok = await confirm({ title: t('operator.confirm.archiveTitle'), variant: 'destructive' });
        if (ok) router.delete(`/operator/${row.id}`, { preserveScroll: true, onSuccess: () => table.reload() });
    }
</script>

{#snippet status({ row }: { row: Row })}
    <Badge variant={row.active ? 'secondary' : 'outline'}>{t(row.active ? 'common.active' : 'common.inactive')}</Badge>
{/snippet}

<DataTable {table} {columns} exportable archivable selectable>
    {#snippet toolbar()}
        {#if can('operator.create')}
            <Button size="sm" onclick={() => router.visit('/operator/create')}><Icon name="plus" />{t('common.add')}</Button>
        {/if}
    {/snippet}
    {#snippet filters(table)}
        <NativeSelect bind:value={table.filters.active}>
            <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
            <NativeSelectOption value="1">{t('common.active')}</NativeSelectOption>
        </NativeSelect>
    {/snippet}
    {#snippet bulk({ keys, clear })}
        <Button size="sm" variant="outline" onclick={() => router.patch('/operator/bulk', { id: keys }, { onSuccess: () => { clear(); table.reload(); } })}>…</Button>
    {/snippet}
    {#snippet actions({ row })}
        <Button size="icon-sm" variant="ghost" onclick={() => destroy(row)}><Icon name="trash-2" /></Button>
    {/snippet}
</DataTable>
```
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { RowKey, Table, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useIsMobile } from '@/frontend/composables/useIsMobile.svelte';
    import { cellValue } from '@/frontend/composables/useTable.svelte';

    import DataTableExport from '@/frontend/components/table/DataTableExport.svelte';
    import DataTablePagination from '@/frontend/components/table/DataTablePagination.svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { Skeleton } from '@/frontend/components/ui/skeleton';
    import { Switch } from '@/frontend/components/ui/switch';
    import { Table as UiTable, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';

    /**
     * define types
     */
    interface BulkContext {
        rows: TRow[];
        keys: RowKey[];
        clear: () => void;
    }

    interface Props {
        table: Table<TRow>;
        columns: TableColumn<TRow>[];
        /** show the search box (default true) */
        searchable?: boolean;
        /** show the export menu (CSV / Excel from `<url>/export`) */
        exportable?: boolean;
        /** show the "show archived" switch (soft-deleting modules) */
        archivable?: boolean;
        /** add a checkbox column and the bulk bar */
        selectable?: boolean;
        /** extra toolbar buttons, right-aligned (Add, ...) */
        toolbar?: Snippet<[Table<TRow>]>;
        /** the filter panel's fields; bind them to `table.filters.<name>`, Apply and Reset are provided */
        filters?: Snippet<[Table<TRow>]>;
        /** the bulk bar's buttons, shown while rows are selected */
        bulk?: Snippet<[BulkContext]>;
        /** the actions of one row (last column, card footer on mobile) */
        actions?: Snippet<[{ row: TRow; value: unknown; index: number }]>;
        /** replaces the default empty state */
        empty?: Snippet;
        class?: string;
    }

    /**
     * define props
     */
    let { table, columns, searchable = true, exportable = false, archivable = false, selectable = false, toolbar, filters, bulk, actions, empty, class: className }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const mobile = useIsMobile();

    /**
     * define variable
     *
     * The skeleton only shows before the first page arrives; later loads dim the rows they replace.
     */
    const id = $props.id();
    let filterOpen = $state(false);
    const skeleton = $derived(!table.loaded && !table.failed);
    const span = $derived(columns.length + (selectable ? 1 : 0) + (actions ? 1 : 0));
    const skeletonRows = $derived(Array.from({ length: Math.min(table.perPage, 8) }, (_, index) => index));
    const mobileColumns = $derived(columns.filter((column) => !column.hideOnMobile));

    /**
     * the sort direction of a column for aria-sort and the arrow icon
     */
    function sortState(column: TableColumn<TRow>): 'ascending' | 'descending' | 'none' {
        if (table.sortColumn !== (column.sortKey ?? column.key)) return 'none';
        return table.sortDir === 'asc' ? 'ascending' : 'descending';
    }

    /**
     * submit the filter panel
     */
    function applyFilters(event: SubmitEvent) {
        event.preventDefault();
        table.applyFilters();
    }
</script>

{#snippet value(column: TableColumn<TRow>, row: TRow, index: number)}
    {@const raw = cellValue(row, column.key)}
    {#if column.cell}
        {@render column.cell({ row, value: raw, index })}
    {:else if raw === null || raw === undefined || raw === ''}
        <span class="data-table-blank">—</span>
    {:else}
        {String(raw)}
    {/if}
{/snippet}

{#snippet selectAll()}
    <Checkbox
        checked={table.allSelected || (table.someSelected && 'indeterminate')}
        disabled={!table.selectableRows.length}
        onCheckedChange={(checked) => table.toggleAll(checked === true)}
        aria-label={t('table.selectAll')}
    />
{/snippet}

{#snippet selectRow(row: TRow)}
    <Checkbox checked={table.isSelected(row)} disabled={!table.canSelect(row)} onCheckedChange={(checked) => table.toggle(row, checked === true)} aria-label={t('table.selectRow')} />
{/snippet}

<div class={['data-table', className]}>
    <div class="data-table-toolbar">
        {#if searchable}
            <div class="data-table-search">
                <Icon name="search" class="data-table-search-icon" />
                <Input type="search" value={table.search} oninput={(event) => table.setSearch(event.currentTarget.value)} placeholder={t('table.search')} aria-label={t('table.search')} />
            </div>
        {/if}
        <div class="data-table-tools">
            {#if filters}
                <Button variant="outline" size="sm" aria-expanded={filterOpen} aria-controls="{id}-filters" onclick={() => (filterOpen = !filterOpen)}>
                    <Icon name="list-filter" />
                    <span class="data-table-button-label">{t('table.filter')}</span>
                    {#if table.activeFilters}
                        <Badge variant="secondary" class="data-table-filter-count">{table.activeFilters}</Badge>
                    {/if}
                </Button>
            {/if}
            {#if archivable}
                <div class="data-table-archive">
                    <Switch id="{id}-archive" checked={table.archive} onCheckedChange={(checked) => table.setArchive(checked)} />
                    <Label for="{id}-archive">{t('table.archive')}</Label>
                </div>
            {/if}
            {#if exportable}
                <DataTableExport ondownload={table.download} />
            {/if}
            <Button variant="outline" size="icon-sm" aria-label={t('table.reload')} disabled={table.loading} onclick={table.reload}>
                <Icon name="refresh-cw" class={[{ 'animate-spin': table.loading && table.loaded }]} />
            </Button>
            {@render toolbar?.(table)}
        </div>
    </div>

    {#if filters && filterOpen}
        <form id="{id}-filters" class="data-table-filters" onsubmit={applyFilters}>
            <div class="data-table-filter-fields">
                {@render filters(table)}
            </div>
            <div class="data-table-filter-actions">
                <Button type="button" variant="ghost" size="sm" onclick={table.resetFilters}>{t('table.filterReset')}</Button>
                <Button type="submit" size="sm">{t('table.filterApply')}</Button>
            </div>
        </form>
    {/if}

    {#if selectable && bulk && table.selection.size}
        <div class="data-table-bulk">
            <span class="data-table-bulk-count">{t('table.selected', { count: table.selection.size, total: table.rows.length })}</span>
            <div class="data-table-bulk-actions">
                {@render bulk({ rows: table.selectedRows, keys: table.selectedKeys, clear: table.clearSelection })}
                <Button variant="ghost" size="sm" onclick={table.clearSelection}>{t('table.clearSelection')}</Button>
            </div>
        </div>
    {/if}

    {#if !skeleton && !table.rows.length}
        {#if table.failed}
            <Empty class="data-table-empty">
                <EmptyHeader>
                    <EmptyMedia variant="icon"><Icon name="tabler:alert-triangle" /></EmptyMedia>
                    <EmptyTitle>{t('table.loadFailed')}</EmptyTitle>
                </EmptyHeader>
                <EmptyContent>
                    <Button variant="outline" size="sm" onclick={table.reload}>
                        <Icon name="refresh-cw" />
                        {t('table.reload')}
                    </Button>
                </EmptyContent>
            </Empty>
        {:else if empty}
            {@render empty()}
        {:else}
            <Empty class="data-table-empty">
                <EmptyHeader>
                    <EmptyMedia variant="icon"><Icon name="inbox" /></EmptyMedia>
                    <EmptyTitle>{t('table.empty')}</EmptyTitle>
                    <EmptyDescription>{t('table.emptyHint')}</EmptyDescription>
                </EmptyHeader>
            </Empty>
        {/if}
    {:else if mobile.matches}
        <div class="data-table-cards" data-loading={table.loading && table.loaded}>
            {#if selectable && !skeleton}
                <div class="data-table-cards-select">
                    {@render selectAll()}
                    <span>{t('table.selectAll')}</span>
                </div>
            {/if}
            {#if skeleton}
                {#each skeletonRows.slice(0, 4) as row (row)}
                    <div class="data-table-card">
                        <Skeleton class="data-table-skeleton" />
                        <Skeleton class="data-table-skeleton" />
                        <Skeleton class="data-table-skeleton" />
                    </div>
                {/each}
            {:else}
                {#each table.rows as row, index (table.keyOf(row))}
                    <div class="data-table-card" data-state={table.isSelected(row) ? 'selected' : undefined}>
                        {#if selectable}
                            <div class="data-table-card-select">{@render selectRow(row)}</div>
                        {/if}
                        <dl class="data-table-card-fields">
                            {#each mobileColumns as column (column.key)}
                                <div class="data-table-card-field">
                                    <dt>{t(column.label)}</dt>
                                    <dd class={column.class}>{@render value(column, row, index)}</dd>
                                </div>
                            {/each}
                        </dl>
                        {#if actions}
                            <div class="data-table-card-actions">{@render actions({ row, value: undefined, index })}</div>
                        {/if}
                    </div>
                {/each}
            {/if}
        </div>
    {:else}
        <div class="data-table-frame" data-loading={table.loading && table.loaded}>
            <UiTable>
                <TableHeader class="data-table-head">
                    <TableRow>
                        {#if selectable}
                            <TableHead class="data-table-select">{@render selectAll()}</TableHead>
                        {/if}
                        {#each columns as column (column.key)}
                            <TableHead class={column.headClass} aria-sort={column.sortable === false ? undefined : sortState(column)}>
                                {#if column.sortable === false}
                                    {t(column.label)}
                                {:else}
                                    <Button variant="ghost" size="sm" class="data-table-sort" aria-label={t('table.sortBy', { column: t(column.label) })} onclick={() => table.sortBy(column.sortKey ?? column.key)}>
                                        {t(column.label)}
                                        {#if sortState(column) === 'ascending'}
                                            <Icon name="arrow-up" />
                                        {:else if sortState(column) === 'descending'}
                                            <Icon name="arrow-down" />
                                        {:else}
                                            <Icon name="arrow-up-down" class="data-table-sort-idle" />
                                        {/if}
                                    </Button>
                                {/if}
                            </TableHead>
                        {/each}
                        {#if actions}
                            <TableHead class="data-table-actions"><span class="sr-only">{t('common.actions')}</span></TableHead>
                        {/if}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#if skeleton}
                        {#each skeletonRows as row (row)}
                            <TableRow>
                                <TableCell colspan={span}><Skeleton class="data-table-skeleton" /></TableCell>
                            </TableRow>
                        {/each}
                    {:else}
                        {#each table.rows as row, index (table.keyOf(row))}
                            <TableRow data-state={table.isSelected(row) ? 'selected' : undefined}>
                                {#if selectable}
                                    <TableCell class="data-table-select">{@render selectRow(row)}</TableCell>
                                {/if}
                                {#each columns as column (column.key)}
                                    <TableCell class={column.class}>{@render value(column, row, index)}</TableCell>
                                {/each}
                                {#if actions}
                                    <TableCell class="data-table-actions">{@render actions({ row, value: undefined, index })}</TableCell>
                                {/if}
                            </TableRow>
                        {/each}
                    {/if}
                </TableBody>
            </UiTable>
        </div>
    {/if}

    {#if table.loaded && table.rows.length}
        <DataTablePagination {table} {selectable} />
    {/if}
</div>
