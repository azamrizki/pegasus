<!--
@component
DataTable — the list view of a module. Desktop: one card, top to bottom: the head (icon and title; saved views,
the archive toggle and the page's buttons from the `toolbar` snippet), the toolbar (⚙ columns, rows per page and auto
refresh, reload, Export, Share; search and the Filter button), the filter panel, the info bar (row count, applied-filter
chips, pager), the column header, the rows with page / filtered totals, and the bottom bar (side scrollbar, row count
or bulk actions, pager).

While the page scrolls, the toolbar and the column header stick a small gap below the app header, and the bottom bar a
small gap above the bottom of the screen, both with rounded corners. The filter panel starts open; it folds once it has
scrolled under the stuck toolbar, the Filter button then floats it over the rows, and it opens in place again when the
page scrolls back up (lib/table/stickyFilters.svelte.ts). Rows are selectable by default (`selectable={false}` turns it
off): a checkbox column, a selection box dragged over them and Shift + click (lib/table/dragSelect.ts); the bulk bar
(the page's `bulk` buttons, Copy selected, Clear) then shows in the info bar and the bottom bar. A row `canSelect`
refuses shows a lock with the reason (`selectHint`) instead of its checkbox. A right click on a row opens its menu at the
pointer: the `menu` items, then select the row, copy the clicked cell and copy the row (DataTableContextMenu).
Phones (below 768px) get one card too: the head, search with the filter-sheet and ⋯ buttons, chips, the range with a
sort menu, the rows as cards with one field per row (DataTableCards; column option `card`) and a floating pager. The ⋯ menu
switches to the desktop table and its ⚙ menu back, remembered for every table (lib/table/layout.svelte.ts); tablets
and up always get the desktop table.
Keys: `/` focuses the search, `mod+enter` (⌘↵ / Ctrl+Enter) applies changed filters or reloads, Enter in the filter
panel applies it like a form (selects and pickers included), Esc closes the floating filter panel. State and requests
live in `useTable()` (composables/useTable.svelte.ts).

Filters are plain form elements in the `filters` snippet: the panel (and the mobile sheet) puts them in a FieldScope
over the draft `table.filters`, so each element's `name` is a filter key. They sit on the system columns of a
12-column grid; give an element `columns` to size it (`columns={6}` for a wide one). The search (and the mobile
sheet's archive switch) are elements too, in a FieldScope over `table.query`.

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

<DataTable {table} {columns} exportable archivable numbered rowLabel={(row) => row.username}>
    {#snippet toolbar()}
        {#if can('operator.create')}
            <Button size="sm" onclick={() => router.visit('/operator/create')}><Icon name="plus" />{t('common.add')}</Button>
        {/if}
    {/snippet}
    {#snippet filters()}
        <SelectElement name="active" label={t('common.status')} emptyLabel={t('common.placeholderAll')} options={[{ value: 'true', label: t('common.active') }]} />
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
    import { useShortcut } from '@/frontend/composables/useShortcut';
    import { useToast } from '@/frontend/composables/useToast';
    import { cellText, cellValue } from '@/frontend/composables/useTable.svelte';
    import { dragSelect } from '@/frontend/lib/table/dragSelect';
    import { tableLayout } from '@/frontend/lib/table/layout.svelte';
    import { StickyFilters } from '@/frontend/lib/table/stickyFilters.svelte';
    import { copyText } from '@/frontend/utils/clipboard';

    import DataTableCards from './DataTableCards.svelte';
    import DataTableCheckbox from './DataTableCheckbox.svelte';
    import DataTableLock from './DataTableLock.svelte';
    import DataTableChips from './DataTableChips.svelte';
    import DataTableContextMenu from './DataTableContextMenu.svelte';
    import DataTableFilters from './DataTableFilters.svelte';
    import DataTableInfo from './DataTableInfo.svelte';
    import DataTablePager from './DataTablePager.svelte';
    import DataTableRowMenu from './DataTableRowMenu.svelte';
    import DataTableSheet from './DataTableSheet.svelte';
    import DataTableTitle from './DataTableTitle.svelte';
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
        /** the card title (default "All records") */
        title?: string;
        /** show the search box (default true) */
        searchable?: boolean;
        searchPlaceholder?: string;
        /** offer CSV / Excel downloads from `<url>/export` in the Export menu */
        exportable?: boolean;
        /** show the archive toggle (soft-deleting modules) in the card head */
        archivable?: boolean;
        /** a checkbox column, drag / Shift + click selection and the bulk bar (default true: Copy selected works on every table) */
        selectable?: boolean;
        /** add a row number column (#) */
        numbered?: boolean;
        /** the page's buttons (Add, ...), at the right of the card head */
        toolbar?: Snippet<[Table<TRow>]>;
        /** the filter elements (SelectElement, DateRangeElement, ...) named after the filter keys; the panel and the mobile sheet put them in a FieldScope over `table.filters` */
        filters?: Snippet<[Table<TRow>]>;
        /** a note in the filter panel's footer, such as the defaults */
        filterHint?: string;
        /** the bulk bar's buttons, shown while rows are selected */
        bulk?: Snippet<[BulkContext]>;
        /** the items of a row's ⋯ menu (DropdownMenuItem, DropdownMenuSeparator, ...) */
        menu?: Snippet<[TableCellContext<TRow>]>;
        /** names a row at the top of its menus, after its number: "Row #12 — operator" */
        rowLabel?: (row: TRow) => string | null | undefined;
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
        title,
        searchable = true,
        searchPlaceholder,
        exportable = false,
        archivable = false,
        selectable = true,
        numbered = false,
        toolbar,
        filters,
        filterHint,
        bulk,
        menu,
        rowLabel,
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
    const shortcut = useShortcut();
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
    /** phones show cards unless the user switched to the desktop table (remembered for every table) */
    const cards = $derived(mobile.matches && !tableLayout.desktop);
    const scope = `${id}-query`;
    const filtersId = `${id}-filters`;
    let head = $state<HTMLDivElement | null>(null);
    let body = $state<HTMLDivElement | null>(null);
    let bar = $state<HTMLDivElement | null>(null);
    let widths = $state.raw<number[]>([]);
    let gridWidth = $state(0);
    let overflow = $state(false);
    let toolbarHeight = $state(0);
    let bottomStuck = $state(false);
    let cardBox = $state<HTMLElement | null>(null);
    let headBox = $state<HTMLElement | null>(null);
    let contextMenu = $state<DataTableContextMenu<TRow> | null>(null);
    let contextIndex = $state<number | null>(null);
    let bottom = $state<HTMLElement | null>(null);
    let floatingPanel = $state<HTMLElement | null>(null);

    const sticky = new StickyFilters({
        enabled: () => Boolean(filters) && !cards,
        open: () => table.filtersOpen,
        setOpen: (open) => table.setFiltersOpen(open),
        anchor: () => body,
    });

    /**
     * selection box and Shift + click selection over the rows body; the box is drawn in the body (under the sticky header
     * and bottom bar) and a drag scrolls near them
     */
    const selectRows = dragSelect<Map<RowKey, TRow>>({
        count: () => table.rows.length,
        isSelected: (index) => {
            const row = table.rows[index];
            return row !== undefined && table.isSelected(row);
        },
        snapshot: () => table.selection,
        apply: (indexes, selected, base) => table.select(indexes.flatMap((index) => (table.rows[index] === undefined ? [] : [table.rows[index]])), selected, base),
        layer: () => body,
        edges: () => ({ top: headBox?.getBoundingClientRect().bottom ?? 0, bottom: bottom?.getBoundingClientRect().top ?? window.innerHeight }),
    });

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
     * keep the header and the bottom scrollbar in line with the body's side scroll; each write is skipped when the
     * other box is already there, so the echo of a synced scroll stops at once (and never cuts a touch fling short)
     */
    function onBodyScroll() {
        if (!body) return;
        const x = scrollX(body);
        if (head && Math.abs(head.scrollLeft - x) > 0.5) head.scrollLeft = x;
        if (bar && Math.abs(bar.scrollLeft - x) > 0.5) bar.scrollLeft = x;
    }

    /**
     * a swipe, trackpad or shift + wheel over the header scrolls the body the same way
     */
    function onHeadScroll() {
        if (!body || !head) return;
        const x = scrollX(head);
        if (Math.abs(body.scrollLeft - x) > 0.5) body.scrollLeft = x;
    }

    /**
     * a box's side scroll within its range: Safari reports a position past the edge while an overscroll bounces
     */
    function scrollX(node: HTMLElement): number {
        return Math.min(Math.max(node.scrollLeft, 0), Math.max(node.scrollWidth - node.clientWidth, 0));
    }

    /**
     * the bottom scrollbar moves the body
     */
    function onBarScroll() {
        if (!body || !bar) return;
        const x = scrollX(bar);
        if (Math.abs(body.scrollLeft - x) > 0.5) body.scrollLeft = x;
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
     * copy one cell's text and say so
     */
    async function copyValue(text: string) {
        if (await copyText(text)) toast.success(t('table.valueCopied'), text);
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
     * follow the page scroll: whether the toolbar and the bottom bar are stuck, and the filter panel's folding
     */
    function onScroll() {
        if (cards) return;
        sticky.update();
        bottomStuck = Boolean(bottom && cardBox && bottom.getBoundingClientRect().bottom < cardBox.getBoundingClientRect().bottom - 1);
    }

    /**
     * measure the sticky toolbar (the column header sticks right under it, so the exact, fractional height) and read the
     * scroll position again whenever the toolbar or the card resizes (rows loading in move the bottom bar)
     */
    function trackSticky(node: HTMLElement) {
        const observer = new ResizeObserver(() => {
            toolbarHeight = node.getBoundingClientRect().height;
            onScroll();
        });
        observer.observe(node);
        if (node.parentElement) observer.observe(node.parentElement);
        return () => observer.disconnect();
    }

    /**
     * a press outside the floating filter panel closes it; presses in menus and popovers (portals next to the app, such
     * as an open select of the panel) and on the Filter button do not
     */
    function onPointerdown(event: PointerEvent) {
        if (!sticky.floating || !cardBox || !(event.target instanceof Element)) return;
        if (floatingPanel?.contains(event.target) || event.target.closest('.data-table-filter-toggle')) return;
        let top: Element = event.target;
        while (top.parentElement && top.parentElement !== document.body) top = top.parentElement;
        if (top.contains(cardBox)) sticky.close();
    }

    /**
     * `/` focuses the search; `mod+enter` (⌘↵ / Ctrl+Enter) applies changed filters, or reloads when nothing changed;
     * Esc closes the floating filter panel
     */
    function onKeydown(event: KeyboardEvent) {
        if (event.defaultPrevented || event.isComposing) return;
        const target = event.target instanceof HTMLElement ? event.target : null;
        if (target?.closest('[role="dialog"], [role="alertdialog"], [role="menu"], [role="listbox"]')) return;
        if (event.key === 'Escape' && sticky.floating) {
            sticky.close();
            return;
        }

        const search = searchable ? document.getElementById(`${scope}-search`) : null;
        if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey && search instanceof HTMLInputElement) {
            if (target?.closest('input, textarea, select, [contenteditable="true"]')) return;
            event.preventDefault();
            search.focus();
            search.select();
        } else if (shortcut.match(event, 'mod+enter')) {
            event.preventDefault();
            if (table.dirty) table.applyFilters();
            else void table.reload();
        }
    }
</script>

<svelte:window onkeydown={onKeydown} onscroll={onScroll} onresize={onScroll} />
<svelte:document onpointerdown={onPointerdown} />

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

{#if cards}
    <div class={['data-table', 'data-table-mobile', className]}>
        <section class="data-table-card" data-loading={table.loading && table.loaded}>
            <DataTableTitle {table} {title} {archivable} {toolbar} />
            <div class="data-table-mobile-tools">
                {#if searchable}
                    <FieldScope value={table.query} layout="stack" id={scope} class="data-table-scope">
                        <TextElement name="search" type="search" class="data-table-search" prefix="icon:search" placeholder={searchPlaceholder ?? t('table.search')} ariaLabel={t('table.search')} autocomplete="off" />
                    </FieldScope>
                {/if}
                <DataTableSheet {table} {columns} fields={filters} {archivable} hint={filterHint} />
                <DropdownMenu>
                    <DropdownMenuTrigger>
                        {#snippet child({ props })}
                            <Button {...props} variant="outline" size="icon" aria-label={t('table.more')} title={t('table.more')}>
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
                            <Icon name="share" />
                            {t('table.share')}
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem onSelect={() => tableLayout.set(true)}>
                            <Icon name="tabler:table" />
                            {t('table.desktopView')}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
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
                        {#if firstTotal >= 0}
                            · {t('table.pageTotal')} <b>{formatTotal(visible[firstTotal], pageTotals[visible[firstTotal].key] ?? 0)}</b>
                        {/if}
                    </span>
                    <DropdownMenu>
                        <DropdownMenuTrigger>
                            {#snippet child({ props })}
                                <button {...props} type="button" class="data-table-mobile-sort" aria-label={t('table.sortLabel')}>
                                    <Icon name={table.sortDir === 'asc' ? 'arrow-up' : 'arrow-down'} />
                                    <span class="data-table-truncate">{sortColumn ? t(sortColumn.label) : t('table.sortLabel')}</span>
                                    <Icon name="chevron-down" />
                                </button>
                            {/snippet}
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="data-table-menu">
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
                </div>
                {#if selectable && table.selection.size}
                    <div class="data-table-mobile-bulk">
                        <span class="data-table-bulk-count">{t('table.selectedCount', { count: table.selection.size })}</span>
                        {#if table.lockedCount}
                            <span class="data-table-locked"><Icon name="tabler:lock" />{t('table.lockedCount', { count: table.lockedCount })}</span>
                        {/if}
                        {@render bulk?.({ rows: table.selectedRows, keys: table.selectedKeys, clear: table.clearSelection })}
                        <button type="button" class="data-table-link" onclick={() => copyRows(table.selectedRows)}>{t('table.copySelected')}</button>
                        <button type="button" class="data-table-link" onclick={table.clearSelection}>{t('table.clear')}</button>
                    </div>
                {/if}
                <DataTableCards {table} columns={visible} {selectable} {skeleton} {menu} {rowLabel} {actions} {card} />
            {/if}
        </section>
        {#if !blank && table.loaded && table.meta.last_page > 1}
            <div class="data-table-mobile-pager">
                <span class="data-table-mobile-range">
                    {t('table.range', { from: table.formatNumber(table.meta.from ?? 0), to: table.formatNumber(table.meta.to ?? 0), total: table.formatNumber(table.meta.total) })}
                </span>
                <DataTablePager {table} compact />
            </div>
        {/if}
    </div>
{:else}
    <div class={['data-table', className]}>
        <section
            class="data-table-card"
            data-loading={table.loading && table.loaded}
            data-stuck={sticky.stuck || undefined}
            style:--data-table-toolbar-height="{toolbarHeight}px"
            bind:this={cardBox}
        >
            <DataTableTitle {table} {title} {archivable} {toolbar} />
            <div class="data-table-sentinel" bind:this={sticky.sentinel}></div>
            <div class="data-table-sticky" bind:this={sticky.sticky} {@attach trackSticky}>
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
                        filterable={Boolean(filters)}
                        filtersShown={table.filtersOpen || sticky.floating}
                        {filtersId}
                        ontogglefilters={sticky.toggle}
                        oncopyrows={() => copyRows(table.rows)}
                        oncopylink={copyLink}
                        oncardview={mobile.matches ? () => tableLayout.set(false) : undefined}
                    />
                </div>
                {#if filters && sticky.floating}
                    <div class="data-table-floating" bind:this={floatingPanel}>
                        <DataTableFilters {table} fields={filters} id={filtersId} hint={filterHint} floating onapplied={sticky.close} />
                    </div>
                {/if}
            </div>
            {#if filters && table.filtersOpen}
                <div class="data-table-panel" bind:this={sticky.panel}>
                    <DataTableFilters {table} fields={filters} id={filtersId} hint={filterHint} />
                </div>
            {/if}
            {#if table.loaded && !blank}
                <DataTableInfo {table} {selectable} {bulk} oncopyselected={() => copyRows(table.selectedRows)} />
            {/if}
            <DataTableContextMenu
                bind:this={contextMenu}
                bind:active={contextIndex}
                {table}
                columns={visible}
                {selectable}
                {menu}
                {rowLabel}
                oncopyrow={(row) => copyRows([row])}
                oncopyvalue={copyValue}
            />
            {#if !blank}
                <div class="data-table-head-sticky" bind:this={headBox}>
                    <div class="data-table-head" bind:this={head} onscroll={onHeadScroll}>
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
                </div>
            {/if}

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
                            <TableBody class="data-table-rows" oncontextmenu={(event: MouseEvent) => contextMenu?.open(event)} {@attach selectable && selectRows}>
                                {#each table.rows as row, index (table.keyOf(row))}
                                    <TableRow data-index={index} data-state={table.isSelected(row) ? 'selected' : undefined} data-context={contextIndex === index || undefined}>
                                        {#if selectable}
                                            <TableCell class="data-table-select">
                                                {#if table.canSelect(row)}
                                                    <DataTableCheckbox checked={table.isSelected(row)} label={t('table.selectRow')} onchange={(checked) => table.toggle(row, checked)} />
                                                {:else}
                                                    <DataTableLock label={table.selectHintOf(row)} />
                                                {/if}
                                            </TableCell>
                                        {/if}
                                        {#if numbered}
                                            <TableCell class="data-table-number">{table.formatNumber((table.meta.from ?? 1) + index)}</TableCell>
                                        {/if}
                                        {#each visible as column (column.key)}
                                            <TableCell class={column.class} data-column={column.key} data-align={column.align} data-muted={column.muted || undefined}>
                                                <DataTableValue {column} {row} {index} />
                                            </TableCell>
                                        {/each}
                                        {#if menu}
                                            <TableCell class="data-table-actions"><DataTableRowMenu {table} context={{ row, value: undefined, index }} {menu} {rowLabel} /></TableCell>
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
                <div class="data-table-bottom" data-stuck={bottomStuck || undefined} bind:this={bottom}>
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
