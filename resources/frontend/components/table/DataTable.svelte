<!--
@component
DataTable — the list view of a module. Desktop: an optional filter panel and the applied-filter chips above a table
card whose top block (toolbar, "Showing … / pager" bar, column header) sticks below the app header while the page
scrolls, a footer with page / filtered totals, and a bottom bar (side scrollbar, pager) that sticks to the bottom.
Mobile: search, a "Filter & sort" sheet, sort and more menus, chips, cards and a compact pager.
Keys: `/` focuses the search, Ctrl + Enter applies changed filters or reloads.
State and requests live in `useTable()` (composables/useTable.svelte.ts).

Filters are plain form elements in the `filters` snippet: the panel (and the mobile sheet) puts them in a FieldScope
over the draft `table.filters`, so each element's `name` is a filter key. They sit on the system columns of a
12-column grid; give an element `columns` to size it (`columns={6}` for a wide one). The search, rows per page and
archive switch are elements too, in a FieldScope over `table.query`.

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

    import { DateRangeElement, SelectElement } from '@/frontend/components/form';
    import { DataTable } from '@/frontend/components/table';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenuItem } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    interface Row {
        id: number;
        username: string;
        fullname: string | null;
        active: boolean;
        created_at: string;
    }

    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const table = useTable<Row>({
        url: '/operator',
        filters: { active: '', from: '', to: '' },
        filterLabels: { active: { label: 'common.status', format: (value) => t(value === '1' ? 'common.active' : 'common.inactive') } },
    });

    const columns: TableColumn<Row>[] = [
        { key: 'username', label: 'operator.columns.username', sub: 'fullname', copy: true },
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

<DataTable {table} {columns} exportable archivable selectable numbered>
    {#snippet toolbar()}
        {#if can('operator.create')}
            <Button size="sm" onclick={() => router.visit('/operator/create')}><Icon name="plus" />{t('common.add')}</Button>
        {/if}
    {/snippet}
    {#snippet filters()}
        <SelectElement name="active" label={t('common.status')} emptyLabel={t('common.placeholderAll')} options={[{ value: '1', label: t('common.active') }]} />
        <DateRangeElement name="from" endName="to" label={t('common.created')} />
    {/snippet}
    {#snippet bulk({ keys, clear })}
        <Button size="sm" variant="outline" onclick={() => router.patch('/operator/bulk', { id: keys }, { onSuccess: () => { clear(); table.reload(); } })}>…</Button>
    {/snippet}
    {#snippet menu({ row })}
        <DropdownMenuItem onSelect={() => router.visit(`/operator/${row.id}/edit`)}><Icon name="pencil" />{t('common.edit')}</DropdownMenuItem>
        <DropdownMenuItem variant="destructive" onSelect={() => destroy(row)}><Icon name="trash-2" />{t('common.delete')}</DropdownMenuItem>
    {/snippet}
</DataTable>
```
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { RowKey, Table, TableCellContext, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useIsMobile } from '@/frontend/composables/useIsMobile.svelte';
    import { useToast } from '@/frontend/composables/useToast';
    import { cellText, cellValue } from '@/frontend/composables/useTable.svelte';
    import { copyText } from '@/frontend/utils/clipboard';

    import DataTableCards from './DataTableCards.svelte';
    import DataTableCheckbox from './DataTableCheckbox.svelte';
    import DataTableChips from './DataTableChips.svelte';
    import DataTableFilters from './DataTableFilters.svelte';
    import DataTableInfo from './DataTableInfo.svelte';
    import DataTablePager from './DataTablePager.svelte';
    import DataTableRowMenu from './DataTableRowMenu.svelte';
    import DataTableSheet from './DataTableSheet.svelte';
    import DataTableToolbar from './DataTableToolbar.svelte';
    import DataTableValue from './DataTableValue.svelte';
    import { FieldScope, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuRadioGroup,
        DropdownMenuRadioItem,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Skeleton } from '@/frontend/components/ui/skeleton';
    import { TableBody, TableCell, TableFooter, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';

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
        searchPlaceholder?: string;
        /** offer CSV / Excel downloads from `<url>/export` in the share menu */
        exportable?: boolean;
        /** show the "Archived" switch (soft-deleting modules): in the filter panel's footer, in the toolbar without one */
        archivable?: boolean;
        /** add a checkbox column and the bulk bar */
        selectable?: boolean;
        /** add a row number column (#) */
        numbered?: boolean;
        /** extra toolbar buttons, right-aligned (Add, ...) */
        toolbar?: Snippet<[Table<TRow>]>;
        /** the filter elements (SelectElement, DateRangeElement, ...) named after the filter keys; the panel and the mobile sheet put them in a FieldScope over `table.filters` */
        filters?: Snippet<[Table<TRow>]>;
        /** a note after the filter panel title, such as the defaults */
        filterHint?: string;
        /** the bulk bar's buttons, shown while rows are selected */
        bulk?: Snippet<[BulkContext]>;
        /** the items of a row's ⋯ menu (DropdownMenuItem, DropdownMenuSeparator, ...) */
        menu?: Snippet<[TableCellContext<TRow>]>;
        /** inline buttons in the last column instead of a menu */
        actions?: Snippet<[TableCellContext<TRow>]>;
        /** the body of a mobile card (default: the first column as title, the rest as label / value lines) */
        card?: Snippet<[TableCellContext<TRow>]>;
        /** replaces the default empty state */
        empty?: Snippet;
        class?: string;
    }

    /**
     * define props
     */
    let {
        table,
        columns,
        searchable = true,
        searchPlaceholder,
        exportable = false,
        archivable = false,
        selectable = false,
        numbered = false,
        toolbar,
        filters,
        filterHint,
        bulk,
        menu,
        actions,
        card,
        empty,
        class: className,
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();
    const mobile = useIsMobile();

    /**
     * define variable
     *
     * The column header is drawn twice: a zero-height copy inside the body table sizes the columns, and the
     * visible header (in the sticky block, outside the side-scrolling body) takes those widths and follows the
     * body's horizontal scroll. The skeleton only shows before the first page arrives (after a short wait), and the
     * rows body then fades in once; later loads swap the rows in place and dim them only when slow.
     * The search box is a TextElement in the toolbar's FieldScope (`scope`), so its input id is `<scope>-search`.
     */
    const id = $props.id();
    const scope = `${id}-query`;
    let head = $state<HTMLDivElement | null>(null);
    let body = $state<HTMLDivElement | null>(null);
    let bar = $state<HTMLDivElement | null>(null);
    let widths = $state.raw<number[]>([]);
    let gridWidth = $state(0);
    let overflow = $state(false);

    const visible = $derived(columns.filter((column) => table.isVisible(column)));
    const skeleton = $derived(!table.loaded && !table.failed);
    const skeletonRows = $derived(Array.from({ length: Math.min(table.perPage, 8) }, (_, index) => index));
    const hasActions = $derived(Boolean(menu || actions));
    const blank = $derived(!skeleton && !table.rows.length);
    const lead = $derived((selectable ? 1 : 0) + (numbered ? 1 : 0));
    const firstTotal = $derived(visible.findIndex((column) => column.total));
    const pageTotals = $derived.by(() => {
        const totals: Record<string, number> = {};
        for (const column of visible.filter((item) => item.total)) {
            totals[column.key] = table.rows.reduce((sum, row) => sum + (Number(cellValue(row, column.key)) || 0), 0);
        }
        return totals;
    });
    const serverTotals = $derived(visible.some((column) => column.total && table.summary.totals[column.key] !== undefined));
    const sortColumn = $derived(columns.find((column) => (column.sortKey ?? column.key) === table.sortColumn));

    /**
     * the sort direction of a column for aria-sort and the arrow icon
     */
    function sortState(column: TableColumn<TRow>): 'ascending' | 'descending' | 'none' {
        if (table.sortColumn !== (column.sortKey ?? column.key)) return 'none';
        return table.sortDir === 'asc' ? 'ascending' : 'descending';
    }

    /**
     * a total in the column's format
     */
    function formatTotal(column: TableColumn<TRow>, value: number): string {
        return column.format ? column.format(value) : table.formatNumber(value);
    }

    /**
     * size the visible header like the body's columns, and note whether the body scrolls sideways; runs again when
     * a column, a row or the card width changes
     */
    function measure(node: HTMLTableElement) {
        void visible.length;
        const update = () => {
            const cells = node.tHead?.rows[0]?.cells;
            if (!cells) return;
            widths = Array.from(cells, (cell) => cell.getBoundingClientRect().width);
            gridWidth = node.getBoundingClientRect().width;
            const scroller = node.parentElement;
            overflow = scroller ? scroller.scrollWidth > scroller.clientWidth + 1 : false;
        };
        const observer = new ResizeObserver(update);
        observer.observe(node);
        if (node.parentElement) observer.observe(node.parentElement);
        for (const cell of node.tHead?.rows[0]?.cells ?? []) observer.observe(cell);
        update();
        return () => observer.disconnect();
    }

    /**
     * keep the header and the bottom scrollbar in line with the body's side scroll
     */
    function onBodyScroll() {
        if (!body) return;
        if (head) head.scrollLeft = body.scrollLeft;
        if (bar && bar.scrollLeft !== body.scrollLeft) bar.scrollLeft = body.scrollLeft;
    }

    /**
     * the bottom scrollbar moves the body
     */
    function onBarScroll() {
        if (body && bar && body.scrollLeft !== bar.scrollLeft) body.scrollLeft = bar.scrollLeft;
    }

    /**
     * rows as tab-separated text with a header line, for pasting into a spreadsheet
     */
    function tsv(rows: TRow[]): string {
        const clean = (text: string) => text.replace(/[\t\r\n]+/g, ' ').trim();
        const lines = [visible.map((column) => clean(t(column.label))).join('\t')];
        for (const row of rows) lines.push(visible.map((column) => clean(cellText(column, row))).join('\t'));
        return lines.join('\n');
    }

    /**
     * copy rows to the clipboard and say so
     */
    async function copyRows(rows: TRow[]) {
        if (!rows.length) return;
        if (await copyText(tsv(rows))) toast.success(t('table.copied', { count: rows.length }), t('table.copiedHint'));
        else toast.error(t('table.copyFailed'));
    }

    /**
     * copy a link that opens the current view
     */
    async function copyLink() {
        if (await copyText(table.shareUrl())) toast.success(t('table.linkCopied'));
        else toast.error(t('table.copyFailed'));
    }

    /**
     * `/` focuses the search; Ctrl (⌘) + Enter applies changed filters, or reloads when nothing changed
     */
    function onKeydown(event: KeyboardEvent) {
        if (event.defaultPrevented || event.isComposing) return;
        const target = event.target instanceof HTMLElement ? event.target : null;
        if (target?.closest('[role="dialog"], [role="alertdialog"], [role="menu"], [role="listbox"]')) return;

        const search = searchable ? document.getElementById(`${scope}-search`) : null;
        if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey && search instanceof HTMLInputElement) {
            if (target?.closest('input, textarea, select, [contenteditable="true"]')) return;
            event.preventDefault();
            search.focus();
            search.select();
        } else if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            if (table.dirty) table.applyFilters();
            else void table.reload();
        }
    }
</script>

<svelte:window onkeydown={onKeydown} />

{#snippet headLabel(column: TableColumn<TRow>, interactive: boolean)}
    {#if column.sortable === false}
        <span class="data-table-head-label">{t(column.label)}</span>
    {:else if interactive}
        <button type="button" class="data-table-sort" data-active={sortState(column) !== 'none' || undefined} aria-label={t('table.sortBy', { column: t(column.label) })} onclick={() => table.sortBy(column.sortKey ?? column.key)}>
            {t(column.label)}
            {#if sortState(column) === 'ascending'}
                <Icon name="arrow-up" />
            {:else if sortState(column) === 'descending'}
                <Icon name="arrow-down" />
            {:else}
                <Icon name="arrow-up-down" />
            {/if}
        </button>
    {:else}
        <span class="data-table-sort">
            {t(column.label)}
            <Icon name="arrow-up-down" />
        </span>
    {/if}
{/snippet}

{#snippet headRow(interactive: boolean)}
    <TableRow>
        {#if selectable}
            <TableHead class="data-table-select">
                {#if interactive}
                    <DataTableCheckbox
                        checked={table.allSelected || (table.someSelected && 'indeterminate')}
                        disabled={!table.selectableRows.length}
                        label={t('table.selectAll')}
                        onchange={(checked) => table.toggleAll(checked)}
                    />
                {/if}
            </TableHead>
        {/if}
        {#if numbered}
            <TableHead class="data-table-number">#</TableHead>
        {/if}
        {#each visible as column (column.key)}
            <TableHead class={column.headClass} data-align={column.align} aria-sort={interactive && column.sortable !== false ? sortState(column) : undefined}>
                {@render headLabel(column, interactive)}
            </TableHead>
        {/each}
        {#if hasActions}
            <TableHead class="data-table-actions"><span class="sr-only">{t('common.actions')}</span></TableHead>
        {/if}
    </TableRow>
{/snippet}

{#snippet emptyState()}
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
{/snippet}

{#if mobile.matches}
    <div class={['data-table', 'data-table-mobile', className]}>
        {#if searchable}
            <FieldScope value={table.query} layout="stack" id={scope} class="data-table-scope">
                <TextElement name="search" type="search" class="data-table-search" prefix="icon:search" placeholder={searchPlaceholder ?? t('table.search')} ariaLabel={t('table.search')} autocomplete="off" />
            </FieldScope>
        {/if}
        <div class="data-table-mobile-tools">
            <DataTableSheet {table} {columns} fields={filters} {archivable} hint={filterHint} />
            <DropdownMenu>
                <DropdownMenuTrigger>
                    {#snippet child({ props })}
                        <Button {...props} variant="outline" size="sm" class="data-table-grow" aria-label={t('table.sortLabel')}>
                            <Icon name={table.sortDir === 'asc' ? 'arrow-up' : 'arrow-down'} />
                            <span class="data-table-truncate">{sortColumn ? t(sortColumn.label) : t('table.sortLabel')}</span>
                        </Button>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent align="center" class="data-table-menu">
                    <DropdownMenuLabel>{t('table.sortLabel')}</DropdownMenuLabel>
                    <DropdownMenuRadioGroup value={table.sortColumn} onValueChange={(value: string) => table.setSort(value, table.sortDir)}>
                        {#each columns.filter((column) => column.sortable !== false) as column (column.key)}
                            <DropdownMenuRadioItem value={column.sortKey ?? column.key}>{t(column.label)}</DropdownMenuRadioItem>
                        {/each}
                    </DropdownMenuRadioGroup>
                    <DropdownMenuSeparator />
                    <DropdownMenuRadioGroup value={table.sortDir} onValueChange={(value: string) => table.setSort(table.sortColumn, value === 'asc' ? 'asc' : 'desc')}>
                        <DropdownMenuRadioItem value="asc">{t('table.ascending')}</DropdownMenuRadioItem>
                        <DropdownMenuRadioItem value="desc">{t('table.descending')}</DropdownMenuRadioItem>
                    </DropdownMenuRadioGroup>
                </DropdownMenuContent>
            </DropdownMenu>
            <DropdownMenu>
                <DropdownMenuTrigger>
                    {#snippet child({ props })}
                        <Button {...props} variant="outline" size="icon-sm" aria-label={t('table.more')}>
                            <Icon name="ellipsis" />
                        </Button>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="data-table-menu">
                    <DropdownMenuItem onSelect={table.reload}>
                        <Icon name="refresh-cw" />
                        {t('table.reload')}
                    </DropdownMenuItem>
                    {#if exportable}
                        <DropdownMenuItem onSelect={() => table.download('csv')}>
                            <Icon name="tabler:file-type-csv" />
                            {t('common.export')}
                            {t('common.exportCsv')}
                        </DropdownMenuItem>
                        <DropdownMenuItem onSelect={() => table.download('xlsx')}>
                            <Icon name="tabler:file-spreadsheet" />
                            {t('common.export')}
                            {t('common.exportXlsx')}
                        </DropdownMenuItem>
                    {/if}
                    <DropdownMenuItem onSelect={() => copyRows(table.rows)}>
                        <Icon name="tabler:copy" />
                        {t('table.copyRows')}
                    </DropdownMenuItem>
                    <DropdownMenuItem onSelect={copyLink}>
                        <Icon name="link" />
                        {t('table.copyLink')}
                    </DropdownMenuItem>
                    {#if table.views.length}
                        <DropdownMenuSeparator />
                        <DropdownMenuLabel>{t('table.savedViews')}</DropdownMenuLabel>
                        {#each table.views as view (view.id)}
                            <DropdownMenuItem onSelect={() => table.applyView(view)}>
                                <Icon name="bookmark" />
                                {view.name}
                            </DropdownMenuItem>
                        {/each}
                    {/if}
                </DropdownMenuContent>
            </DropdownMenu>
            {@render toolbar?.(table)}
        </div>
        {#if table.chips.length}
            <DataTableChips {table} scroll />
        {/if}
        {#if blank}
            {@render emptyState()}
        {:else}
            <div class="data-table-mobile-summary">
                <span>
                    {#if table.meta.total}
                        {t('table.range', { from: table.formatNumber(table.meta.from ?? 0), to: table.formatNumber(table.meta.to ?? 0), total: table.formatNumber(table.meta.total) })}
                    {/if}
                </span>
                {#if firstTotal >= 0}
                    <span>{t('table.pageTotal')} <b>{formatTotal(visible[firstTotal], pageTotals[visible[firstTotal].key] ?? 0)}</b></span>
                {/if}
            </div>
            {#if selectable && table.selection.size}
                <div class="data-table-mobile-bulk">
                    <span class="data-table-bulk-count">{t('table.selectedCount', { count: table.selection.size })}</span>
                    {@render bulk?.({ rows: table.selectedRows, keys: table.selectedKeys, clear: table.clearSelection })}
                    <button type="button" class="data-table-link" onclick={table.clearSelection}>{t('table.clear')}</button>
                </div>
            {/if}
            <DataTableCards {table} columns={visible} {selectable} {skeleton} {menu} {actions} {card} />
            {#if table.loaded && table.meta.last_page > 1}
                <div class="data-table-mobile-pager">
                    <DataTablePager {table} compact />
                </div>
            {/if}
        {/if}
    </div>
{:else}
    <div class={['data-table', className]}>
        {#if filters}
            <DataTableFilters {table} fields={filters} hint={filterHint} {archivable} />
        {/if}
        {#if table.chips.length}
            <DataTableChips {table} />
        {/if}

        <section class="data-table-card" data-loading={table.loading && table.loaded}>
            <div class="data-table-sticky">
                <div class="data-table-sticky-box">
                    {#if table.loading}
                        <div class="data-table-progress" role="progressbar" aria-label={t('table.reload')}><i></i></div>
                    {/if}
                    <DataTableToolbar
                        {table}
                        {columns}
                        {scope}
                        {searchable}
                        {searchPlaceholder}
                        {exportable}
                        archivable={archivable && (!filters || !table.filtersOpen)}
                        {toolbar}
                        oncopyrows={() => copyRows(table.rows)}
                        oncopylink={copyLink}
                    />
                    {#if table.loaded && !blank}
                        <DataTableInfo {table} {selectable} {bulk} oncopyselected={() => copyRows(table.selectedRows)} />
                    {/if}
                    {#if !blank}
                        <div class="data-table-head" bind:this={head}>
                            <table data-slot="table" class="ui-table data-table-grid" style:width={gridWidth ? `${gridWidth}px` : undefined} style:table-layout={widths.length ? 'fixed' : undefined}>
                                {#if widths.length}
                                    <colgroup>
                                        {#each widths as width, index (index)}
                                            <col style:width="{width}px" />
                                        {/each}
                                    </colgroup>
                                {/if}
                                <TableHeader class="data-table-header">
                                    {@render headRow(true)}
                                </TableHeader>
                            </table>
                        </div>
                    {/if}
                </div>
            </div>

            {#if blank}
                <div class="data-table-blank-state">{@render emptyState()}</div>
            {:else}
                <div class="data-table-body" bind:this={body} onscroll={onBodyScroll}>
                    <table data-slot="table" class="ui-table data-table-grid" {@attach measure}>
                        <TableHeader class="data-table-sizer" aria-hidden="true">
                            {@render headRow(false)}
                        </TableHeader>
                        {#if skeleton}
                            <TableBody class="data-table-skeleton-rows">
                                {#each skeletonRows as row (row)}
                                    <TableRow>
                                        {#if lead}
                                            <TableCell colspan={lead}><Skeleton class="data-table-skeleton" /></TableCell>
                                        {/if}
                                        {#each visible as column (column.key)}
                                            <TableCell><Skeleton class="data-table-skeleton" /></TableCell>
                                        {/each}
                                        {#if hasActions}
                                            <TableCell></TableCell>
                                        {/if}
                                    </TableRow>
                                {/each}
                            </TableBody>
                        {:else}
                            <TableBody class="data-table-rows">
                                {#each table.rows as row, index (table.keyOf(row))}
                                    <TableRow data-state={table.isSelected(row) ? 'selected' : undefined}>
                                        {#if selectable}
                                            <TableCell class="data-table-select">
                                                <DataTableCheckbox
                                                    checked={table.isSelected(row)}
                                                    disabled={!table.canSelect(row)}
                                                    label={t('table.selectRow')}
                                                    onchange={(checked) => table.toggle(row, checked)}
                                                />
                                            </TableCell>
                                        {/if}
                                        {#if numbered}
                                            <TableCell class="data-table-number">{table.formatNumber((table.meta.from ?? 1) + index)}</TableCell>
                                        {/if}
                                        {#each visible as column (column.key)}
                                            <TableCell class={column.class} data-align={column.align} data-muted={column.muted || undefined}>
                                                <DataTableValue {column} {row} {index} />
                                            </TableCell>
                                        {/each}
                                        {#if menu}
                                            <TableCell class="data-table-actions"><DataTableRowMenu context={{ row, value: undefined, index }} {menu} /></TableCell>
                                        {:else if actions}
                                            <TableCell class="data-table-actions">{@render actions({ row, value: undefined, index })}</TableCell>
                                        {/if}
                                    </TableRow>
                                {/each}
                            </TableBody>
                        {/if}
                        {#if firstTotal >= 0 && !skeleton}
                            <TableFooter class="data-table-totals">
                                <TableRow>
                                    {#if lead + firstTotal}
                                        <TableCell colspan={lead + firstTotal} class="data-table-totals-label">
                                            {t('table.pageTotal')} <span>· {t('table.rowCount', { count: table.rows.length })}</span>
                                        </TableCell>
                                    {/if}
                                    {#each visible.slice(firstTotal) as column (column.key)}
                                        <TableCell data-align={column.align}>{column.total ? formatTotal(column, pageTotals[column.key] ?? 0) : ''}</TableCell>
                                    {/each}
                                    {#if hasActions}
                                        <TableCell></TableCell>
                                    {/if}
                                </TableRow>
                                {#if serverTotals}
                                    <TableRow>
                                        {#if lead + firstTotal}
                                            <TableCell colspan={lead + firstTotal} class="data-table-totals-label">
                                                {t('table.filteredTotal')}
                                                <span>· {t('table.rowCount', { count: table.meta.total })}, {t('table.fromServer')}</span>
                                            </TableCell>
                                        {/if}
                                        {#each visible.slice(firstTotal) as column (column.key)}
                                            <TableCell data-align={column.align}>
                                                {#if column.total && table.summary.totals[column.key] !== undefined}
                                                    <b>{formatTotal(column, table.summary.totals[column.key])}</b>
                                                {/if}
                                            </TableCell>
                                        {/each}
                                        {#if hasActions}
                                            <TableCell></TableCell>
                                        {/if}
                                    </TableRow>
                                {/if}
                            </TableFooter>
                        {/if}
                    </table>
                </div>
            {/if}

            {#if table.loaded && !blank}
                <div class="data-table-bottom">
                    <div class="data-table-bottom-box">
                        {#if overflow}
                            <div class="data-table-scrollbar" bind:this={bar} onscroll={onBarScroll}>
                                <div style:width="{gridWidth}px"></div>
                            </div>
                        {/if}
                        <DataTableInfo {table} {selectable} {bulk} where="bottom" oncopyselected={() => copyRows(table.selectedRows)} />
                    </div>
                </div>
            {/if}
        </section>
    </div>
{/if}
