/**
 * define import
 */
import type { Snippet } from 'svelte';

/**
 * useDataTable — a hand-written, rune-based subset of TanStack Table (table-core v9) for the data-table examples
 * and blocks. Same names and semantics as tanstack where they overlap, so shadcn's data-table code ports line by
 * line.
 *
 * ```ts
 * const table = useDataTable({
 *     get data() { return payments; },        // read lazily: a getter keeps the table in sync with $state/props
 *     columns,                                 // ColumnDef<Payment>[] (see below)
 *     getRowId: (row) => row.id,               // optional, default: the row's index as a string
 *     initialState: { pagination: { pageIndex: 0, pageSize: 10 } },
 * });
 * ```
 *
 * Columns (`ColumnDef<TData>`):
 * - `accessorKey: 'email'` or `accessorFn: (row) => …` plus `id` make a data column; a column with only an `id` is
 *   a display column (checkbox, actions).
 * - `header` / `cell`: a string or a snippet taking `HeaderContext` / `CellContext` (`{ table, column, header }`,
 *   `{ table, column, row, cell, getValue, renderValue }`). Defaults: header = the accessorKey, cell = the value.
 * - `enableSorting`, `enableHiding`, `enableColumnFilter` (default true; display columns can't sort or filter),
 *   `sortFn` ('auto' | 'alphanumeric' | 'text' | 'basic' | 'datetime' | function), `sortDescFirst`,
 *   `invertSorting`, `filterFn` ('auto' | 'includesString' | 'equals' | 'weakEquals' | 'inNumberRange' |
 *   'arrIncludes' | function), `meta`.
 *
 * Rendering header/cell content (snippets can't be called from TS), as tanstack's FlexRender does:
 * ```svelte
 * {#snippet flex(content, context)}
 *     {#if typeof content === 'string'}{content}{:else if content}{@render content(context)}{/if}
 * {/snippet}
 * {#each table.getHeaderGroups() as group (group.id)} {#each group.headers as header (header.id)}
 *     {@render flex(header.column.columnDef.header, header.getContext())} …
 * {#each table.getRowModel().rows as row (row.id)} {#each row.getVisibleCells() as cell (cell.id)}
 *     {#if cell.column.columnDef.cell}{@render flex(cell.column.columnDef.cell, cell.getContext())}{:else}{cell.renderValue()}{/if}
 * ```
 *
 * State (reactive `table.state`, set through the setters, each taking a value or an updater function):
 * - sorting `{ id, desc }[]` — `setSorting`, `column.toggleSorting(desc?, multi?)`, `column.getIsSorted()`,
 *   `column.getToggleSortingHandler()`, `column.clearSorting()`; tanstack's toggle cycle and auto sort functions.
 * - columnFilters `{ id, value }[]` — `setColumnFilters`, `column.setFilterValue(v)` (an empty value removes
 *   the filter), `column.getFilterValue()`, `column.getIsFiltered()`; `setGlobalFilter` is not implemented.
 * - columnVisibility `Record<id, boolean>` — `column.getIsVisible()`, `column.toggleVisibility(v?)`,
 *   `column.getCanHide()`, `table.getVisibleLeafColumns()`, `toggleAllColumnsVisible(v?)`.
 * - rowSelection `Record<rowId, boolean>` — `row.getIsSelected()`, `row.toggleSelected(v?)`,
 *   `toggleAllRowsSelected(v?)`, `toggleAllPageRowsSelected(v?)`, `getIs{All,Some}{,Page}RowsSelected()`.
 * - pagination `{ pageIndex, pageSize }` (pageSize 10) — `nextPage()`, `previousPage()`, `firstPage()`,
 *   `lastPage()`, `setPageIndex`, `setPageSize`, `getCanNextPage()`, `getCanPreviousPage()`, `getPageCount()`.
 *   Like tanstack's autoResetPageIndex, changing the sorting or the filters goes back to the first page.
 * `on<State>Change` options are called after every change with the new value.
 *
 * Row models (all reactive): `getCoreRowModel()` → `getFilteredRowModel()` → `getSortedRowModel()` →
 * `getPaginationRowModel()` (= `getRowModel()`), plus `getSelectedRowModel()`,
 * `getFilteredSelectedRowModel()`, `getRowCount()`. Columns: `getAllColumns()`, `getAllLeafColumns()`,
 * `getVisibleLeafColumns()`, `getColumn(id)`, `getHeaderGroups()` (one flat group: no column groups).
 * Not implemented: column groups, grouping, expanding, pinning, sizing, faceting, global filter, manual
 * (server-side) modes.
 */

/**
 * define types
 */
export type Updater<T> = T | ((old: T) => T);

export type SortDirection = 'asc' | 'desc';
export type SortingState = { id: string; desc: boolean }[];
export type ColumnFiltersState = { id: string; value: unknown }[];
export type ColumnVisibilityState = Record<string, boolean>;
export type RowSelectionState = Record<string, boolean>;
export interface PaginationState {
    pageIndex: number;
    pageSize: number;
}

export interface TableState {
    sorting: SortingState;
    columnFilters: ColumnFiltersState;
    columnVisibility: ColumnVisibilityState;
    rowSelection: RowSelectionState;
    pagination: PaginationState;
}

export type SortFn<TData> = (rowA: Row<TData>, rowB: Row<TData>, columnId: string) => number;
export type FilterFn<TData> = ((row: Row<TData>, columnId: string, filterValue: unknown) => boolean) & {
    autoRemove?: (value: unknown) => boolean;
};
export type BuiltInSortFn = 'alphanumeric' | 'text' | 'basic' | 'datetime';
export type BuiltInFilterFn = 'includesString' | 'equals' | 'weakEquals' | 'inNumberRange' | 'arrIncludes';

export interface HeaderContext<TData> {
    table: DataTable<TData>;
    column: Column<TData>;
    header: Header<TData>;
}

export interface CellContext<TData> {
    table: DataTable<TData>;
    column: Column<TData>;
    row: Row<TData>;
    cell: Cell<TData>;
    getValue: <T = unknown>() => T;
    renderValue: <T = unknown>() => T | null;
}

/** what a header or cell shows: text, or a snippet called with the context */
export type Renderable<TContext> = string | Snippet<[TContext]>;

export interface ColumnDef<TData> {
    id?: string;
    accessorKey?: keyof TData & string;
    accessorFn?: (row: TData, index: number) => unknown;
    header?: Renderable<HeaderContext<TData>>;
    cell?: Renderable<CellContext<TData>>;
    enableSorting?: boolean;
    enableHiding?: boolean;
    enableColumnFilter?: boolean;
    sortFn?: 'auto' | BuiltInSortFn | SortFn<TData>;
    sortDescFirst?: boolean;
    invertSorting?: boolean;
    filterFn?: 'auto' | BuiltInFilterFn | FilterFn<TData>;
    meta?: Record<string, unknown>;
}

export interface TableOptions<TData> {
    data: TData[];
    columns: ColumnDef<TData>[];
    getRowId?: (row: TData, index: number) => string;
    initialState?: Partial<TableState>;
    enableRowSelection?: boolean | ((row: Row<TData>) => boolean);
    enableSorting?: boolean;
    enableHiding?: boolean;
    enableColumnFilters?: boolean;
    enableSortingRemoval?: boolean;
    enableMultiSort?: boolean;
    sortDescFirst?: boolean;
    onSortingChange?: (sorting: SortingState) => void;
    onColumnFiltersChange?: (filters: ColumnFiltersState) => void;
    onColumnVisibilityChange?: (visibility: ColumnVisibilityState) => void;
    onRowSelectionChange?: (selection: RowSelectionState) => void;
    onPaginationChange?: (pagination: PaginationState) => void;
}

export interface RowModel<TData> {
    rows: Row<TData>[];
    flatRows: Row<TData>[];
    rowsById: Record<string, Row<TData>>;
}

export interface Column<TData> {
    id: string;
    depth: 0;
    columnDef: ColumnDef<TData>;
    accessorFn?: (row: TData, index: number) => unknown;
    getCanSort(): boolean;
    getIsSorted(): false | SortDirection;
    getSortIndex(): number;
    getFirstSortDir(): SortDirection;
    getNextSortingOrder(): false | SortDirection;
    toggleSorting(desc?: boolean, multi?: boolean): void;
    clearSorting(): void;
    getToggleSortingHandler(): (event: MouseEvent) => void;
    getCanFilter(): boolean;
    getFilterValue(): unknown;
    getIsFiltered(): boolean;
    setFilterValue(value: Updater<unknown>): void;
    getCanHide(): boolean;
    getIsVisible(): boolean;
    toggleVisibility(value?: boolean): void;
}

export interface Header<TData> {
    id: string;
    index: number;
    depth: 0;
    colSpan: 1;
    rowSpan: 0;
    isPlaceholder: false;
    column: Column<TData>;
    getContext(): HeaderContext<TData>;
}

export interface HeaderGroup<TData> {
    id: string;
    depth: 0;
    headers: Header<TData>[];
}

export interface Cell<TData> {
    id: string;
    row: Row<TData>;
    column: Column<TData>;
    getValue<T = unknown>(): T;
    renderValue<T = unknown>(): T | null;
    getContext(): CellContext<TData>;
}

export interface Row<TData> {
    id: string;
    index: number;
    depth: 0;
    original: TData;
    subRows: Row<TData>[];
    getValue<T = unknown>(columnId: string): T;
    renderValue<T = unknown>(columnId: string): T | null;
    getCanSelect(): boolean;
    getIsSelected(): boolean;
    toggleSelected(value?: boolean): void;
    getAllCells(): Cell<TData>[];
    getVisibleCells(): Cell<TData>[];
}

/**
 * define variable
 */
const reSplitAlphaNumeric = /([0-9]+)/gm;

/**
 * a value as sortable text (tanstack's toString in sortFns)
 */
function toText(value: unknown): string {
    if (typeof value === 'number') return isNaN(value) || !isFinite(value) ? '' : String(value);
    return typeof value === 'string' ? value : '';
}

/**
 * plain comparison
 */
function compareBasic(a: unknown, b: unknown): number {
    return a === b ? 0 : (a as number) > (b as number) ? 1 : -1;
}

/**
 * natural order: digit runs compare as numbers, the rest as text (tanstack's compareAlphanumeric)
 */
function compareAlphanumeric(a: string, b: string): number {
    const aChunks = a.split(reSplitAlphaNumeric).filter(Boolean);
    const bChunks = b.split(reSplitAlphaNumeric).filter(Boolean);
    while (aChunks.length && bChunks.length) {
        const aChunk = aChunks.shift() as string;
        const bChunk = bChunks.shift() as string;
        const aNumber = parseInt(aChunk, 10);
        const bNumber = parseInt(bChunk, 10);
        const aIsNumber = !isNaN(aNumber);
        const bIsNumber = !isNaN(bNumber);
        if (!aIsNumber && !bIsNumber) {
            if (aChunk > bChunk) return 1;
            if (bChunk > aChunk) return -1;
            continue;
        }
        if (aIsNumber !== bIsNumber) return aIsNumber ? 1 : -1;
        if (aNumber > bNumber) return 1;
        if (bNumber > aNumber) return -1;
    }
    return aChunks.length - bChunks.length;
}

const sortFns: Record<BuiltInSortFn, SortFn<unknown>> = {
    alphanumeric: (a, b, id) =>
        compareAlphanumeric(toText(a.getValue(id)).toLowerCase(), toText(b.getValue(id)).toLowerCase()),
    text: (a, b, id) => compareBasic(toText(a.getValue(id)).toLowerCase(), toText(b.getValue(id)).toLowerCase()),
    basic: (a, b, id) => compareBasic(a.getValue(id), b.getValue(id)),
    datetime: (a, b, id) => {
        const valueOf = (value: unknown) => (value instanceof Date ? value.getTime() : value);
        return compareBasic(valueOf(a.getValue(id)), valueOf(b.getValue(id)));
    },
};

/**
 * build a filter function with its auto-remove rule
 */
function filterFn(
    test: (value: unknown, filterValue: unknown) => boolean,
    autoRemove: (value: unknown) => boolean,
): FilterFn<unknown> {
    return Object.assign((row: Row<unknown>, id: string, filterValue: unknown) => test(row.getValue(id), filterValue), {
        autoRemove,
    });
}

const isFalsy = (value: unknown) => value === undefined || value === null || value === '';

const filterFns: Record<BuiltInFilterFn, FilterFn<unknown>> = {
    includesString: filterFn(
        (value, filterValue) =>
            value != null &&
            String(value as string)
                .toLowerCase()
                .includes(String(filterValue as string).toLowerCase()),
        isFalsy,
    ),
    equals: filterFn((value, filterValue) => value === filterValue, isFalsy),
    weakEquals: filterFn((value, filterValue) => value == filterValue, isFalsy),
    inNumberRange: filterFn(
        (value, filterValue) => {
            const [min, max] = (filterValue ?? []) as [number | undefined, number | undefined];
            const number = Number(value);
            return (min === undefined || number >= min) && (max === undefined || number <= max);
        },
        (value) => !Array.isArray(value) || (isFalsy(value[0]) && isFalsy(value[1])),
    ),
    arrIncludes: filterFn(
        (value, filterValue) => Array.isArray(value) && value.includes(filterValue),
        (value) => isFalsy(value) || (Array.isArray(value) && !value.length),
    ),
};

/**
 * apply a value-or-updater
 */
function resolve<T>(updater: Updater<T>, old: T): T {
    return typeof updater === 'function' ? (updater as (old: T) => T)(old) : updater;
}

/**
 * DataTable — the table instance. Create it with `useDataTable(options)` during component initialisation.
 */
export class DataTable<TData> {
    readonly options: TableOptions<TData>;

    state = $state<TableState>({
        sorting: [],
        columnFilters: [],
        columnVisibility: {},
        rowSelection: {},
        pagination: { pageIndex: 0, pageSize: 10 },
    });

    /** the columns, rebuilt only when the column definitions change */
    readonly #columns = $derived.by(() => this.options.columns.map((def) => this.#createColumn(def)));

    readonly #coreRowModel = $derived.by(() => {
        const getRowId = this.options.getRowId ?? ((_row: TData, index: number) => String(index));
        const rows = this.options.data.map((original, index) =>
            this.#createRow(original, index, getRowId(original, index)),
        );
        return this.#model(rows);
    });

    readonly #filteredRowModel = $derived.by(() => {
        const core = this.#coreRowModel;
        const filters = this.state.columnFilters
            .map((filter) => ({ filter, column: this.getColumn(filter.id) }))
            .filter(({ column }) => column?.getCanFilter());
        if (!filters.length) return core;
        const rows = core.rows.filter((row) =>
            filters.every(({ filter, column }) =>
                this.#resolveFilterFn(column as Column<TData>)(row, filter.id, filter.value),
            ),
        );
        return this.#model(rows);
    });

    readonly #sortedRowModel = $derived.by(() => {
        const filtered = this.#filteredRowModel;
        const sorting = this.state.sorting
            .map((sort) => ({ sort, column: this.getColumn(sort.id) }))
            .filter(({ column }) => column?.getCanSort())
            .map(({ sort, column }) => ({
                ...sort,
                invert: !!column?.columnDef.invertSorting,
                sortFn: this.#resolveSortFn(column as Column<TData>),
            }));
        if (!sorting.length || !filtered.rows.length) return filtered;
        const rows = filtered.rows.slice().sort((a, b) => {
            for (const entry of sorting) {
                let result = entry.sortFn(a, b, entry.id);
                if (result !== 0) {
                    if (entry.desc) result *= -1;
                    if (entry.invert) result *= -1;
                    return result;
                }
            }
            return a.index - b.index;
        });
        return this.#model(rows);
    });

    readonly #paginationRowModel = $derived.by(() => {
        const sorted = this.#sortedRowModel;
        const { pageIndex, pageSize } = this.state.pagination;
        const start = pageIndex * pageSize;
        return this.#model(sorted.rows.slice(start, start + pageSize));
    });

    constructor(options: TableOptions<TData>) {
        this.options = options;
        const initial = options.initialState ?? {};
        this.state = {
            sorting: initial.sorting ?? [],
            columnFilters: initial.columnFilters ?? [],
            columnVisibility: initial.columnVisibility ?? {},
            rowSelection: initial.rowSelection ?? {},
            pagination: { pageIndex: 0, pageSize: 10, ...initial.pagination },
        };
    }

    /**
     * state setters
     */

    /**
     * replace the sorting (back to the first page, like autoResetPageIndex)
     */
    setSorting(updater: Updater<SortingState>) {
        this.state.sorting = resolve(updater, $state.snapshot(this.state.sorting) as SortingState);
        this.options.onSortingChange?.(this.state.sorting);
        this.setPageIndex(0);
    }

    /**
     * replace the column filters (back to the first page)
     */
    setColumnFilters(updater: Updater<ColumnFiltersState>) {
        this.state.columnFilters = resolve(updater, $state.snapshot(this.state.columnFilters) as ColumnFiltersState);
        this.options.onColumnFiltersChange?.(this.state.columnFilters);
        this.setPageIndex(0);
    }

    /**
     * replace the column visibility map
     */
    setColumnVisibility(updater: Updater<ColumnVisibilityState>) {
        this.state.columnVisibility = resolve(updater, { ...this.state.columnVisibility });
        this.options.onColumnVisibilityChange?.(this.state.columnVisibility);
    }

    /**
     * replace the row selection map
     */
    setRowSelection(updater: Updater<RowSelectionState>) {
        this.state.rowSelection = resolve(updater, { ...this.state.rowSelection });
        this.options.onRowSelectionChange?.(this.state.rowSelection);
    }

    /**
     * replace the pagination state
     */
    setPagination(updater: Updater<PaginationState>) {
        this.state.pagination = resolve(updater, { ...this.state.pagination });
        this.options.onPaginationChange?.(this.state.pagination);
    }

    /**
     * columns and headers
     */

    /**
     * every column, in definition order
     */
    getAllColumns(): Column<TData>[] {
        return this.#columns;
    }

    /**
     * every leaf column (there are no column groups, so the same as getAllColumns)
     */
    getAllLeafColumns(): Column<TData>[] {
        return this.#columns;
    }

    /**
     * the columns that are not hidden
     */
    getVisibleLeafColumns(): Column<TData>[] {
        return this.#columns.filter((column) => column.getIsVisible());
    }

    /**
     * a column by id
     */
    getColumn(id: string): Column<TData> | undefined {
        return this.#columns.find((column) => column.id === id);
    }

    /**
     * the header rows: one group with a header per visible column
     */
    getHeaderGroups(): HeaderGroup<TData>[] {
        const headers = this.getVisibleLeafColumns().map((column, index) => this.#createHeader(column, index));
        return [{ id: '0', depth: 0, headers }];
    }

    /**
     * show or hide every hideable column
     */
    toggleAllColumnsVisible(value?: boolean) {
        const next = value ?? !this.getIsAllColumnsVisible();
        this.setColumnVisibility(
            Object.fromEntries(this.#columns.map((column) => [column.id, next ? true : !column.getCanHide()])),
        );
    }

    /**
     * every column is visible
     */
    getIsAllColumnsVisible(): boolean {
        return this.#columns.every((column) => column.getIsVisible());
    }

    /**
     * row models
     */

    /**
     * every row of the data
     */
    getCoreRowModel(): RowModel<TData> {
        return this.#coreRowModel;
    }

    /**
     * the rows that pass the column filters
     */
    getFilteredRowModel(): RowModel<TData> {
        return this.#filteredRowModel;
    }

    /**
     * the filtered rows, sorted
     */
    getSortedRowModel(): RowModel<TData> {
        return this.#sortedRowModel;
    }

    /**
     * the sorted rows on the current page
     */
    getPaginationRowModel(): RowModel<TData> {
        return this.#paginationRowModel;
    }

    /**
     * the rows to render
     */
    getRowModel(): RowModel<TData> {
        return this.#paginationRowModel;
    }

    /**
     * every selected row
     */
    getSelectedRowModel(): RowModel<TData> {
        return this.#model(this.#coreRowModel.rows.filter((row) => row.getIsSelected()));
    }

    /**
     * the selected rows among the filtered ones
     */
    getFilteredSelectedRowModel(): RowModel<TData> {
        return this.#model(this.#filteredRowModel.rows.filter((row) => row.getIsSelected()));
    }

    /**
     * a row by id
     */
    getRow(id: string): Row<TData> | undefined {
        return this.#coreRowModel.rowsById[id];
    }

    /**
     * row selection
     */

    /**
     * every selectable filtered row is selected
     */
    getIsAllRowsSelected(): boolean {
        const rows = this.#filteredRowModel.flatRows.filter((row) => row.getCanSelect());
        return rows.length > 0 && rows.every((row) => row.getIsSelected());
    }

    /**
     * some, but not all, filtered rows are selected
     */
    getIsSomeRowsSelected(): boolean {
        const count = this.#filteredRowModel.flatRows.filter((row) => row.getIsSelected()).length;
        return count > 0 && count < this.#filteredRowModel.flatRows.length;
    }

    /**
     * every selectable row on the page is selected
     */
    getIsAllPageRowsSelected(): boolean {
        const rows = this.#paginationRowModel.flatRows.filter((row) => row.getCanSelect());
        return rows.length > 0 && rows.every((row) => row.getIsSelected());
    }

    /**
     * some, but not all, rows on the page are selected
     */
    getIsSomePageRowsSelected(): boolean {
        if (this.getIsAllPageRowsSelected()) return false;
        return this.#paginationRowModel.flatRows.some((row) => row.getCanSelect() && row.getIsSelected());
    }

    /**
     * select or deselect every selectable row (all pages)
     */
    toggleAllRowsSelected(value?: boolean) {
        this.#toggleRows(this.#coreRowModel.flatRows, value ?? !this.getIsAllRowsSelected());
    }

    /**
     * select or deselect every selectable row on the current page
     */
    toggleAllPageRowsSelected(value?: boolean) {
        this.#toggleRows(this.#paginationRowModel.flatRows, value ?? !this.getIsAllPageRowsSelected());
    }

    /**
     * pagination
     */

    /**
     * number of pages (at least 1)
     */
    getPageCount(): number {
        return Math.max(1, Math.ceil(this.#sortedRowModel.rows.length / this.state.pagination.pageSize));
    }

    /**
     * number of rows across all pages
     */
    getRowCount(): number {
        return this.#sortedRowModel.rows.length;
    }

    /**
     * there is a page before this one
     */
    getCanPreviousPage(): boolean {
        return this.state.pagination.pageIndex > 0;
    }

    /**
     * there is a page after this one
     */
    getCanNextPage(): boolean {
        return this.state.pagination.pageIndex < this.getPageCount() - 1;
    }

    /**
     * go to a page, clamped to the existing ones
     */
    setPageIndex(updater: Updater<number>) {
        const next = resolve(updater, this.state.pagination.pageIndex);
        const pageIndex = Math.max(0, Math.min(next, this.getPageCount() - 1));
        if (pageIndex !== this.state.pagination.pageIndex) this.setPagination((old) => ({ ...old, pageIndex }));
    }

    /**
     * change the page size, keeping the first visible row on screen
     */
    setPageSize(updater: Updater<number>) {
        const pageSize = Math.max(1, resolve(updater, this.state.pagination.pageSize));
        this.setPagination((old) => ({ pageSize, pageIndex: Math.floor((old.pageIndex * old.pageSize) / pageSize) }));
    }

    /**
     * the previous page
     */
    previousPage() {
        this.setPageIndex((index) => index - 1);
    }

    /**
     * the next page
     */
    nextPage() {
        this.setPageIndex((index) => index + 1);
    }

    /**
     * the first page
     */
    firstPage() {
        this.setPageIndex(0);
    }

    /**
     * the last page
     */
    lastPage() {
        this.setPageIndex(this.getPageCount() - 1);
    }

    /**
     * builders
     */

    /**
     * a row model from a list of rows
     */
    #model(rows: Row<TData>[]): RowModel<TData> {
        return { rows, flatRows: rows, rowsById: Object.fromEntries(rows.map((row) => [row.id, row])) };
    }

    /**
     * select or deselect a list of rows in one state change
     */
    #toggleRows(rows: Row<TData>[], value: boolean) {
        this.setRowSelection((old) => {
            for (const row of rows) {
                if (!row.getCanSelect()) continue;
                if (value) old[row.id] = true;
                else delete old[row.id];
            }
            return old;
        });
    }

    /**
     * the sort function a column uses ('auto' samples the first filtered rows, like tanstack)
     */
    #resolveSortFn(column: Column<TData>): SortFn<TData> {
        const sortFn = column.columnDef.sortFn ?? 'auto';
        if (typeof sortFn === 'function') return sortFn;
        if (sortFn !== 'auto') return sortFns[sortFn] as SortFn<TData>;
        let name: BuiltInSortFn | undefined;
        let isString = false;
        for (const row of this.#filteredRowModel.flatRows.slice(0, 10)) {
            const value = row.getValue(column.id);
            if (value instanceof Date) {
                name = 'datetime';
                break;
            }
            if (typeof value === 'string') {
                isString = true;
                if (value.split(reSplitAlphaNumeric).length > 1) {
                    name = 'alphanumeric';
                    break;
                }
            }
        }
        return sortFns[name ?? (isString ? 'text' : 'basic')] as SortFn<TData>;
    }

    /**
     * the filter function a column uses ('auto' picks one from the first value's type, like tanstack)
     */
    #resolveFilterFn(column: Column<TData>): FilterFn<TData> {
        const fn = column.columnDef.filterFn ?? 'auto';
        if (typeof fn === 'function') return fn;
        if (fn !== 'auto') return filterFns[fn] as FilterFn<TData>;
        const value = this.#coreRowModel.flatRows.map((row) => row.getValue(column.id)).find((item) => item != null);
        if (typeof value === 'string') return filterFns.includesString as FilterFn<TData>;
        if (typeof value === 'number') return filterFns.inNumberRange as FilterFn<TData>;
        if (Array.isArray(value)) return filterFns.arrIncludes as FilterFn<TData>;
        if (typeof value === 'boolean' || (value !== null && typeof value === 'object')) {
            return filterFns.equals as FilterFn<TData>;
        }
        return filterFns.weakEquals as FilterFn<TData>;
    }

    /**
     * a column object for a definition
     */
    #createColumn(def: ColumnDef<TData>): Column<TData> {
        const id = def.id ?? def.accessorKey ?? '';
        const accessorFn =
            def.accessorFn ??
            (def.accessorKey ? (row: TData) => (row as Record<string, unknown>)[def.accessorKey as string] : undefined);
        const columnDef: ColumnDef<TData> = { header: def.accessorKey, ...def };
        const column: Column<TData> = {
            id,
            depth: 0,
            columnDef,
            accessorFn,
            getCanSort: () => !!accessorFn && (def.enableSorting ?? true) && (this.options.enableSorting ?? true),
            getIsSorted: () => {
                const entry = this.state.sorting.find((sort) => sort.id === id);
                return entry ? (entry.desc ? 'desc' : 'asc') : false;
            },
            getSortIndex: () => this.state.sorting.findIndex((sort) => sort.id === id),
            getFirstSortDir: () => {
                const descFirst = def.sortDescFirst ?? this.options.sortDescFirst;
                if (descFirst !== undefined) return descFirst ? 'desc' : 'asc';
                const value = this.getFilteredRowModel()
                    .flatRows.slice(0, 10)
                    .map((row) => row.getValue(id))
                    .find((item) => item != null);
                return typeof value === 'string' ? 'asc' : 'desc';
            },
            getNextSortingOrder: () => {
                const first = column.getFirstSortDir();
                const sorted = column.getIsSorted();
                if (!sorted) return first;
                if (sorted !== first && (this.options.enableSortingRemoval ?? true)) return false;
                return sorted === 'desc' ? 'asc' : 'desc';
            },
            toggleSorting: (desc, multi) => {
                const nextOrder = column.getNextSortingOrder();
                const manual = desc !== undefined;
                const multiMode = !!multi && (this.options.enableMultiSort ?? true);
                this.setSorting((old) => {
                    const existing = old.find((sort) => sort.id === id);
                    const nextDesc = manual ? !!desc : nextOrder === 'desc';
                    if (existing && !manual && !nextOrder) return multiMode ? old.filter((sort) => sort.id !== id) : [];
                    if (multiMode && old.length) {
                        return existing
                            ? old.map((sort) => (sort.id === id ? { id, desc: nextDesc } : sort))
                            : [...old, { id, desc: nextDesc }];
                    }
                    return [{ id, desc: nextDesc }];
                });
            },
            clearSorting: () => this.setSorting((old) => old.filter((sort) => sort.id !== id)),
            getToggleSortingHandler: () => (event: MouseEvent) => {
                if (column.getCanSort()) column.toggleSorting(undefined, event.shiftKey);
            },
            getCanFilter: () =>
                !!accessorFn && (def.enableColumnFilter ?? true) && (this.options.enableColumnFilters ?? true),
            getFilterValue: () => this.state.columnFilters.find((filter) => filter.id === id)?.value,
            getIsFiltered: () => this.state.columnFilters.some((filter) => filter.id === id),
            setFilterValue: (updater) => {
                this.setColumnFilters((old) => {
                    const previous = old.find((filter) => filter.id === id);
                    const value = resolve(updater, previous?.value);
                    const fn = this.#resolveFilterFn(column);
                    const remove = value === undefined || (fn.autoRemove ? fn.autoRemove(value) : value === '');
                    if (remove) return old.filter((filter) => filter.id !== id);
                    if (previous) return old.map((filter) => (filter.id === id ? { id, value } : filter));
                    return [...old, { id, value }];
                });
            },
            getCanHide: () => (def.enableHiding ?? true) && (this.options.enableHiding ?? true),
            getIsVisible: () => this.state.columnVisibility[id] ?? true,
            toggleVisibility: (value) => {
                if (!column.getCanHide()) return;
                this.setColumnVisibility((old) => ({ ...old, [id]: value ?? !column.getIsVisible() }));
            },
        };
        return column;
    }

    /**
     * a header object for a visible column
     */
    #createHeader(column: Column<TData>, index: number): Header<TData> {
        const header: Header<TData> = {
            id: column.id,
            index,
            depth: 0,
            colSpan: 1,
            rowSpan: 0,
            isPlaceholder: false,
            column,
            getContext: () => ({ table: this, column, header }),
        };
        return header;
    }

    /**
     * a row object (its cells are created on demand, so they follow the column visibility)
     */
    #createRow(original: TData, index: number, id: string): Row<TData> {
        const values = new Map<string, unknown>();
        const row: Row<TData> = {
            id,
            index,
            depth: 0,
            original,
            subRows: [],
            getValue: <T>(columnId: string) => {
                if (!values.has(columnId))
                    values.set(columnId, this.getColumn(columnId)?.accessorFn?.(original, index));
                return values.get(columnId) as T;
            },
            renderValue: <T>(columnId: string) => (row.getValue<T>(columnId) ?? null) as T | null,
            getCanSelect: () => {
                const enable = this.options.enableRowSelection ?? true;
                return typeof enable === 'function' ? enable(row) : enable;
            },
            getIsSelected: () => !!this.state.rowSelection[id],
            toggleSelected: (value) => {
                const next = value ?? !row.getIsSelected();
                if (next && !row.getCanSelect()) return;
                this.setRowSelection((old) => {
                    if (next) old[id] = true;
                    else delete old[id];
                    return old;
                });
            },
            getAllCells: () => this.getAllLeafColumns().map((column) => this.#createCell(row, column)),
            getVisibleCells: () => this.getVisibleLeafColumns().map((column) => this.#createCell(row, column)),
        };
        return row;
    }

    /**
     * a cell object
     */
    #createCell(row: Row<TData>, column: Column<TData>): Cell<TData> {
        const cell: Cell<TData> = {
            id: `${row.id}_${column.id}`,
            row,
            column,
            getValue: <T>() => row.getValue<T>(column.id),
            renderValue: <T>() => row.renderValue<T>(column.id),
            getContext: () => ({
                table: this,
                column,
                row,
                cell,
                getValue: <T>() => cell.getValue<T>(),
                renderValue: <T>() => cell.renderValue<T>(),
            }),
        };
        return cell;
    }
}

/**
 * Create a data table. Pass `data` as a getter when it comes from $state or props.
 */
export function useDataTable<TData>(options: TableOptions<TData>): DataTable<TData> {
    return new DataTable(options);
}
