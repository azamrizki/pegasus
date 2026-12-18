/**
 * define import
 */
import type { Snippet } from 'svelte';

import { router } from '@inertiajs/svelte';
import { onMount } from 'svelte';
import { useI18n } from '@/frontend/composables/useI18n';
import { useToast } from '@/frontend/composables/useToast';

/**
 * define types
 */
export type SortDir = 'asc' | 'desc';
export type ExportFormat = 'csv' | 'xlsx';
export type FilterValue = string | number | boolean | null | undefined;
export type RowKey = string | number;

/** what a cell snippet (and the row actions / menu snippets) receives */
export interface TableCellContext<TRow> {
    row: TRow;
    value: unknown;
    index: number;
}

/**
 * A column of `<DataTable>`.
 * - `key`: the row field shown (dot paths such as `role.name` work) and the default sort column.
 * - `label`: an i18n key, translated by the table.
 * - `sortable` (default true): the header toggles `sortColumn` = `sortKey ?? key` on the server.
 * - `cell`: a snippet for custom content. Without it the value is shown (through `format` when given), `—` when
 *   empty; `sub` adds a muted second line (another field's dot path) and `copy` a copy button on hover.
 * - `align`: `right` for amounts; `class` / `headClass`: extra classes on the cells / the header cell.
 * - `muted`: secondary data such as dates, shown in the muted colour on one line (table and cards alike).
 * - `hidden`: hidden until the user shows it in the Columns menu; `hideable: false` keeps it out of that menu.
 * - `total`: the footer sums the column for the page, and shows the server's total for every filtered row
 *   (`summary.totals[key]`, sent by the module's `tableSummary()`).
 * - `text`: the plain text used by "Copy rows" (default: the formatted value).
 * - `hideOnMobile` drops the field from the cards; `card: 'head'` puts it in the card's head next to the title (a status
 *   badge).
 */
export interface TableColumn<TRow> {
    key: string;
    label: string;
    sortable?: boolean;
    sortKey?: string;
    cell?: Snippet<[TableCellContext<TRow>]>;
    format?: (value: unknown, row?: TRow) => string;
    sub?: string;
    copy?: boolean;
    align?: 'left' | 'center' | 'right';
    muted?: boolean;
    class?: string;
    headClass?: string;
    hidden?: boolean;
    hideable?: boolean;
    total?: boolean;
    text?: (row: TRow) => string;
    hideOnMobile?: boolean;
    card?: 'head';
}

/** the paging part of Laravel's LengthAwarePaginator JSON */
export interface TablePage {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

/** what the server says about the whole view: the row count without filters and the column totals */
export interface TableSummary {
    /** null when no filter or search is active (it would equal the total) */
    unfiltered: number | null;
    totals: Record<string, number>;
}

/** how a filter shows in the "Showing results for" chips: an i18n key, or a key plus a value formatter */
export type FilterLabel = string | { label: string; format?: (value: FilterValue) => string };

/** a saved combination of search, sort and filters, kept in the browser */
export interface SavedView {
    id: string;
    name: string;
    search: string;
    sortColumn: string;
    sortDir: SortDir;
    filters: Record<string, FilterValue>;
}

/** an applied filter as a chip */
export interface FilterChip {
    key: string;
    label: string;
    value: string;
}

export interface UseTableOptions<TRow> {
    /** the module's base URL: rows come from `<url>/table`, exports from `<url>/export` */
    url: string;
    /** override the rows endpoint */
    tableUrl?: string;
    /** override the export endpoint */
    exportUrl?: string;
    /** default sort column and direction (sent until the user sorts) */
    sortColumn?: string;
    sortDir?: SortDir;
    /** rows per page (default 25) and the choices offered */
    perPage?: number;
    perPageOptions?: number[];
    /** the default filter values ("Reset to defaults" goes back to them); every non-empty one is sent as a query parameter */
    filters?: Record<string, FilterValue>;
    /** chip labels of the filters; a filter without one shows its key */
    filterLabels?: Record<string, FilterLabel>;
    /** reload every N seconds (0 = off, the default); the user can change it, and it pauses while rows are selected */
    autoRefresh?: number;
    /** where the browser keeps the column choice, saved views and auto refresh (default: the url) */
    storageKey?: string;
    /** the row identity used for selection (default `row.id`) */
    rowKey?: (row: TRow) => RowKey;
    /** whether a row can be selected for bulk actions (default: every row) */
    canSelect?: (row: TRow) => boolean;
    /** why a row cannot be selected: an i18n key shown on its lock (default "This row can't be selected") */
    selectHint?: (row: TRow) => string | undefined;
    /** load on mount (default true) */
    autoload?: boolean;
    /** read the view from the address bar on mount and keep the address bar on the current view (default true) */
    syncUrl?: boolean;
}

interface TableResponse<TRow> {
    success?: boolean;
    data?: TablePage & { data: TRow[] };
    summary?: Partial<TableSummary>;
    message?: string;
}

interface StoredState {
    columns?: Record<string, boolean>;
    views?: SavedView[];
    refresh?: number;
}

/**
 * define variable
 */
const RESERVED = ['page', 'perPage', 'search', 'sortColumn', 'sortDir', 'archive', 'format'];
const SEARCH_DEBOUNCE = 350;
const STORAGE_PREFIX = 'pegasus.table:';
export const REFRESH_OPTIONS = [0, 15, 30, 60, 300];

/**
 * Table — the state of one server-side table: query (search, sort, paging, filters, archive), the current page of
 * rows, the row selection, and the per-browser choices (visible columns, saved views, auto refresh). Created by
 * useTable(); handed to `<DataTable {table}>`.
 *
 * Filters have two copies: `filters` is the draft the filter elements write (DataTable binds its filter panel's
 * FieldScope to it), `applied` is what the rows were loaded with. `dirtyKeys` lists the fields changed but not applied
 * yet. `query` is the search / rows per page / archive trio as a FieldScope value, for the toolbar's elements.
 */
export class Table<TRow> {
    readonly options: UseTableOptions<TRow>;
    readonly perPageOptions: number[];
    readonly defaults: Record<string, FilterValue>;

    rows = $state.raw<TRow[]>([]);
    meta = $state.raw<TablePage>({ current_page: 1, last_page: 1, per_page: 25, total: 0, from: null, to: null });
    summary = $state.raw<TableSummary>({ unfiltered: null, totals: {} });
    loading = $state(false);
    loaded = $state(false);
    failed = $state(false);

    search = $state('');
    sortColumn = $state('');
    sortDir = $state<SortDir>('asc');
    page = $state(1);
    perPage = $state(25);
    archive = $state(false);
    filters = $state<Record<string, FilterValue>>({});
    applied = $state.raw<Record<string, FilterValue>>({});

    selection = $state.raw<Map<RowKey, TRow>>(new Map());

    columnVisibility = $state.raw<Record<string, boolean>>({});
    views = $state.raw<SavedView[]>([]);
    filtersOpen = $state(true);
    refresh = $state(0);
    refreshLeft = $state(0);

    readonly selectedRows = $derived([...this.selection.values()]);
    readonly selectedKeys = $derived([...this.selection.keys()]);
    readonly selectableRows = $derived(this.rows.filter((row) => this.canSelect(row)));
    /** rows of this page that cannot be selected (they show a lock instead of a checkbox) */
    readonly lockedCount = $derived(this.rows.length - this.selectableRows.length);
    readonly allSelected = $derived(
        this.selectableRows.length > 0 && this.selectableRows.every((row) => this.isSelected(row)),
    );
    readonly someSelected = $derived(this.selection.size > 0 && !this.allSelected);
    readonly activeFilters = $derived(Object.values(this.applied).filter((value) => !isEmpty(value)).length);
    readonly dirtyKeys = $derived(
        [...new Set([...Object.keys(this.filters), ...Object.keys(this.applied)])].filter(
            (key) => normalize(this.filters[key]) !== normalize(this.applied[key]),
        ),
    );
    readonly dirty = $derived(this.dirtyKeys.length > 0);
    /**
     * The live query fields as a FieldScope value: reading follows the table, writing runs setSearch (debounced),
     * setPerPage or setArchive, so a TextElement `search`, a SelectElement `perPage` (string) and a SwitchElement
     * `archive` drive the table. Accessors, not data: never use it with a ButtonElement `reset`.
     */
    readonly query: Record<string, unknown> = queryOf(this);
    readonly chips = $derived(
        Object.entries(this.applied)
            .filter(([, value]) => !isEmpty(value))
            .map(([key, value]): FilterChip => this.chipOf(key, value)),
    );
    /** the saved view the table shows right now (same search, sort and applied filters), if any */
    readonly activeView = $derived(this.views.find((view) => this.#isCurrent(view)));

    readonly #defaultPerPage: number;
    readonly #defaultSort: { column: string; dir: SortDir };
    #controller: AbortController | null = null;
    #timer: ReturnType<typeof setTimeout> | null = null;
    #ticker: ReturnType<typeof setInterval> | null = null;
    #i18n = useI18n();
    #t = this.#i18n.t;
    #toast = useToast();

    constructor(options: UseTableOptions<TRow>) {
        this.options = options;
        this.perPageOptions = options.perPageOptions ?? [25, 50, 100, 200, 500];
        this.sortColumn = options.sortColumn ?? 'created_at';
        this.sortDir = options.sortDir ?? 'desc';
        this.perPage = options.perPage ?? this.perPageOptions[0];
        this.#defaultPerPage = this.perPage;
        this.#defaultSort = { column: this.sortColumn, dir: this.sortDir };
        this.defaults = { ...options.filters };
        this.filters = { ...options.filters };
        this.applied = { ...options.filters };
        this.refresh = options.autoRefresh ?? 0;
        this.refreshLeft = this.refresh;
    }

    /**
     * the rows endpoint
     */
    get tableUrl(): string {
        return this.options.tableUrl ?? `${this.options.url.replace(/\/$/, '')}/table`;
    }

    /**
     * the export endpoint
     */
    get exportUrl(): string {
        return this.options.exportUrl ?? `${this.options.url.replace(/\/$/, '')}/export`;
    }

    /**
     * the query describing the current view (applied filters only); exports leave out the paging
     */
    params(paging = true): URLSearchParams {
        const params = new URLSearchParams();
        if (paging) {
            params.set('page', String(this.page));
            params.set('perPage', String(this.perPage));
        }
        if (this.search) params.set('search', this.search);
        params.set('sortColumn', this.sortColumn);
        params.set('sortDir', this.sortDir);
        params.set('archive', this.archive ? 'true' : 'false');
        for (const [key, value] of Object.entries(this.applied)) {
            if (!isEmpty(value))
                params.set(key, typeof value === 'boolean' ? (value ? 'true' : 'false') : String(value));
        }
        return params;
    }

    /**
     * the current view for the address bar and shared links: only what differs from the defaults (page 1, the default
     * rows per page and sort, live rows, the default filters; a default filter that was cleared is kept as `key=`)
     */
    viewParams(): URLSearchParams {
        const params = new URLSearchParams();
        if (this.page > 1) params.set('page', String(this.page));
        if (this.perPage !== this.#defaultPerPage) params.set('perPage', String(this.perPage));
        if (this.search) params.set('search', this.search);
        if (this.sortColumn !== this.#defaultSort.column || this.sortDir !== this.#defaultSort.dir) {
            params.set('sortColumn', this.sortColumn);
            params.set('sortDir', this.sortDir);
        }
        if (this.archive) params.set('archive', 'true');
        for (const key of new Set([...Object.keys(this.defaults), ...Object.keys(this.applied)])) {
            const value = this.applied[key];
            if (normalize(value) === normalize(this.defaults[key])) continue;
            params.set(
                key,
                isEmpty(value) ? '' : typeof value === 'boolean' ? (value ? 'true' : 'false') : String(value),
            );
        }
        return params;
    }

    /**
     * a link to this page that opens the same view (the table reads it back on mount)
     */
    shareUrl(): string {
        if (typeof window === 'undefined') return '';
        const query = this.viewParams().toString();
        return `${window.location.origin}${window.location.pathname}${query ? `?${query}` : ''}`;
    }

    /**
     * take the initial view from the address bar, so a shared or reloaded URL opens the same rows
     */
    readUrl(search: string) {
        const params = new URLSearchParams(search);
        const page = Number(params.get('page'));
        const perPage = Number(params.get('perPage'));
        const sortDir = params.get('sortDir');
        if (page > 0) this.page = page;
        if (this.perPageOptions.includes(perPage)) this.perPage = perPage;
        if (params.get('search')) this.search = params.get('search') ?? '';
        if (params.get('sortColumn')) this.sortColumn = params.get('sortColumn') ?? this.sortColumn;
        if (sortDir === 'asc' || sortDir === 'desc') this.sortDir = sortDir;
        if (params.get('archive') === 'true' || params.get('archive') === '1') this.archive = true;
        for (const [key, value] of params) {
            if (!RESERVED.includes(key)) this.filters[key] = value;
        }
        this.applied = { ...this.filters };
    }

    /**
     * fetch the current page; a newer request cancels the one still running
     */
    load = async (): Promise<void> => {
        this.#controller?.abort();
        const controller = new AbortController();
        this.#controller = controller;
        this.loading = true;

        try {
            const response = await fetch(`${this.tableUrl}?${this.params().toString()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: controller.signal,
            });

            /** the session is gone: let Inertia follow the redirect to the sign-in page */
            if (response.status === 401 || response.status === 419) {
                router.reload();
                return;
            }

            const body = (await response.json().catch(() => null)) as TableResponse<TRow> | null;
            if (!response.ok || !body?.success || !body.data) throw new Error(body?.message ?? response.statusText);

            const { data, ...meta } = body.data;
            this.rows = data;
            this.meta = meta;
            this.summary = { unfiltered: body.summary?.unfiltered ?? null, totals: body.summary?.totals ?? {} };
            this.selection = new Map();
            this.failed = false;
            this.loaded = true;
            this.#syncUrl();

            /** a filter or a deletion can leave the page past the end: go to the last one */
            if (meta.last_page > 0 && this.page > meta.last_page) {
                this.page = meta.last_page;
                void this.load();
            }
        } catch (error) {
            if (controller.signal.aborted) return;
            this.failed = true;
            this.#toast.error(
                this.#t('table.loadFailed'),
                error instanceof Error && error.message ? error.message : undefined,
            );
        } finally {
            if (this.#controller === controller) {
                this.loading = false;
                this.#controller = null;
                this.refreshLeft = this.refresh;
            }
        }
    };

    /**
     * reload the current page (after a create, update or delete)
     */
    reload = (): Promise<void> => this.load();

    /**
     * set the search text and load the first page once typing pauses
     */
    setSearch = (value: string) => {
        this.search = value;
        if (this.#timer) clearTimeout(this.#timer);
        this.#timer = setTimeout(() => {
            this.page = 1;
            void this.load();
        }, SEARCH_DEBOUNCE);
    };

    /**
     * sort by a column, or flip the direction when it is the current one
     */
    sortBy = (column: string) => {
        if (this.sortColumn === column) {
            this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            this.sortColumn = column;
            this.sortDir = 'asc';
        }
        this.page = 1;
        void this.load();
    };

    /**
     * set the sort column and direction at once (the mobile sheet)
     */
    setSort = (column: string, dir: SortDir) => {
        this.sortColumn = column;
        this.sortDir = dir;
        this.page = 1;
        void this.load();
    };

    /**
     * open a page, clamped to the existing ones
     */
    goTo = (page: number) => {
        const next = Math.max(1, Math.min(Math.trunc(page) || 1, this.meta.last_page || 1));
        if (next === this.page && this.loaded) return;
        this.page = next;
        void this.load();
    };

    /**
     * change the page size and go back to the first page
     */
    setPerPage = (perPage: number) => {
        this.perPage = perPage;
        this.page = 1;
        void this.load();
    };

    /**
     * show the archived (soft-deleted) rows instead of the live ones
     */
    setArchive = (archive: boolean) => {
        this.archive = archive;
        this.page = 1;
        void this.load();
    };

    /**
     * merge filter values into the draft (when given), apply the draft and load the first page
     */
    applyFilters = (values: Record<string, FilterValue> = {}) => {
        this.filters = { ...this.filters, ...values };
        this.applied = { ...this.filters };
        this.page = 1;
        void this.load();
    };

    /**
     * put back the default filters and load the first page
     */
    resetFilters = () => {
        const keys = new Set([...Object.keys(this.filters), ...Object.keys(this.defaults)]);
        this.applyFilters(Object.fromEntries([...keys].map((key) => [key, this.defaults[key]])));
    };

    /**
     * clear every filter, defaults included, and load the first page
     */
    clearFilters = () => {
        this.applyFilters(Object.fromEntries(Object.keys(this.filters).map((key) => [key, undefined])));
    };

    /**
     * drop one applied filter (its chip's ×)
     */
    removeFilter = (key: string) => {
        this.applyFilters({ [key]: undefined });
    };

    /**
     * throw away the draft changes
     */
    discardFilters = () => {
        this.filters = { ...this.applied };
    };

    /**
     * whether a filter field differs from what is applied
     */
    isDirty = (...keys: string[]): boolean => keys.some((key) => this.dirtyKeys.includes(key));

    /**
     * download the rows of the current view (no paging) as CSV or Excel, keeping the server's file name
     */
    download = async (format: ExportFormat): Promise<void> => {
        const params = this.params(false);
        params.set('format', format);

        try {
            const response = await fetch(`${this.exportUrl}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                this.#toast.error(this.#t(response.status === 403 ? 'common.exportForbidden' : 'common.exportFailed'));
                return;
            }

            const disposition = response.headers.get('Content-Disposition') ?? '';
            const filename = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition)?.[1] ?? `export.${format}`;
            const url = URL.createObjectURL(await response.blob());
            const link = document.createElement('a');
            link.href = url;
            link.download = decodeURIComponent(filename);
            link.click();

            /** revoke late: Safari can cancel the download if the blob URL goes away right after click() */
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch {
            this.#toast.error(this.#t('common.exportFailed'));
        }
    };

    /**
     * a number in the app locale (the same on the server and in the browser)
     */
    formatNumber = (value: number): string => new Intl.NumberFormat(this.#i18n.locale).format(value);

    /**
     * the identity of a row
     */
    keyOf = (row: TRow): RowKey => this.options.rowKey?.(row) ?? (row as { id: RowKey }).id;

    /**
     * whether a row may be selected
     */
    canSelect = (row: TRow): boolean => this.options.canSelect?.(row) ?? true;

    /**
     * the translated reason a row cannot be selected
     */
    selectHintOf = (row: TRow): string => this.#t(this.options.selectHint?.(row) ?? 'table.cannotSelect');

    /**
     * whether a row is selected
     */
    isSelected = (row: TRow): boolean => this.selection.has(this.keyOf(row));

    /**
     * select or unselect one row
     */
    toggle = (row: TRow, selected = !this.isSelected(row)) => {
        if (!this.canSelect(row)) return;
        const next = new Map(this.selection);
        if (selected) next.set(this.keyOf(row), row);
        else next.delete(this.keyOf(row));
        this.selection = next;
    };

    /**
     * select or unselect every selectable row of the page
     */
    toggleAll = (selected = !this.allSelected) => {
        this.selection = selected ? new Map(this.selectableRows.map((row) => [this.keyOf(row), row])) : new Map();
    };

    /**
     * select or unselect several rows at once, starting from `base` (default: the current selection); rows that cannot
     * be selected are skipped. Drag selection passes the selection it started from, so rows it leaves go back.
     */
    select = (rows: TRow[], selected: boolean, base: Map<RowKey, TRow> = this.selection) => {
        const next = new Map(base);
        for (const row of rows) {
            if (!this.canSelect(row)) continue;
            if (selected) next.set(this.keyOf(row), row);
            else next.delete(this.keyOf(row));
        }
        this.selection = next;
    };

    /**
     * drop the selection
     */
    clearSelection = () => {
        this.selection = new Map();
    };

    /**
     * whether a column shows: the user's choice, else its `hidden` default
     */
    isVisible = (column: TableColumn<TRow>): boolean => this.columnVisibility[column.key] ?? !column.hidden;

    /**
     * show or hide a column and remember it
     */
    setVisible = (key: string, visible: boolean) => {
        this.columnVisibility = { ...this.columnVisibility, [key]: visible };
        this.#store();
    };

    /**
     * forget the column choice
     */
    resetColumns = () => {
        this.columnVisibility = {};
        this.#store();
    };

    /**
     * open or close the filter panel (it starts open on every visit; DataTable folds it while its toolbar is stuck)
     */
    setFiltersOpen = (open: boolean) => {
        this.filtersOpen = open;
    };

    /**
     * save the current search, sort and applied filters under a name (an existing name is replaced)
     */
    saveView = (name: string) => {
        const view: SavedView = {
            id: `${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`,
            name: name.trim(),
            search: this.search,
            sortColumn: this.sortColumn,
            sortDir: this.sortDir,
            filters: { ...this.applied },
        };
        if (!view.name) return;
        this.views = [...this.views.filter((saved) => saved.name !== view.name), view];
        this.#store();
    };

    /**
     * open a saved view
     */
    applyView = (view: SavedView) => {
        this.search = view.search;
        this.sortColumn = view.sortColumn;
        this.sortDir = view.sortDir;
        const keys = new Set([...Object.keys(this.filters), ...Object.keys(view.filters)]);
        this.applyFilters(Object.fromEntries([...keys].map((key) => [key, view.filters[key]])));
    };

    /**
     * forget a saved view
     */
    deleteView = (id: string) => {
        this.views = this.views.filter((view) => view.id !== id);
        this.#store();
    };

    /**
     * change the auto refresh interval (seconds, 0 = off) and remember it
     */
    setRefresh = (seconds: number) => {
        this.refresh = seconds;
        this.refreshLeft = seconds;
        this.#store();
    };

    /**
     * read the browser's saved choices and start the auto refresh clock (browser only, from onMount)
     */
    restore = () => {
        try {
            const stored = JSON.parse(localStorage.getItem(this.#storageKey) ?? '{}') as StoredState;
            if (stored.columns) this.columnVisibility = stored.columns;
            if (Array.isArray(stored.views)) this.views = stored.views;
            if (typeof stored.refresh === 'number' && REFRESH_OPTIONS.includes(stored.refresh)) {
                this.refresh = stored.refresh;
                this.refreshLeft = stored.refresh;
            }
        } catch {
            /** unreadable storage: keep the defaults */
        }

        this.#ticker = setInterval(this.#tick, 1000);
    };

    /**
     * stop the pending search, request and clock (the page is going away)
     */
    dispose = () => {
        if (this.#timer) clearTimeout(this.#timer);
        if (this.#ticker) clearInterval(this.#ticker);
        this.#controller?.abort();
    };

    /**
     * one second of the auto refresh clock; it waits while loading, while rows are selected and while the tab is hidden
     */
    #tick = () => {
        if (!this.refresh || this.loading || this.selection.size || document.hidden) return;
        this.refreshLeft = Math.max(0, this.refreshLeft - 1);
        if (this.refreshLeft === 0) void this.load();
    };

    /**
     * the chip of one applied filter
     */
    chipOf(key: string, value: FilterValue): FilterChip {
        const label = this.options.filterLabels?.[key];
        const name = typeof label === 'string' ? label : (label?.label ?? key);
        const format = typeof label === 'object' ? label.format : undefined;
        return { key, label: this.#t(name), value: format ? format(value) : String(value) };
    }

    /**
     * whether a saved view matches the current search, sort and applied filters
     */
    #isCurrent(view: SavedView): boolean {
        if (view.search !== this.search || view.sortColumn !== this.sortColumn || view.sortDir !== this.sortDir)
            return false;
        const keys = new Set([...Object.keys(this.applied), ...Object.keys(view.filters)]);
        return [...keys].every((key) => normalize(this.applied[key]) === normalize(view.filters[key]));
    }

    /**
     * put the current view in the address bar (replacing the history entry, through Inertia so its page URL follows),
     * so the URL can be copied, shared or reloaded
     */
    #syncUrl() {
        if (this.options.syncUrl === false || typeof window === 'undefined') return;
        const { pathname, search, hash } = window.location;
        const query = this.viewParams().toString();
        const url = `${pathname}${query ? `?${query}` : ''}${hash}`;
        if (url === `${pathname}${search}${hash}`) return;
        router.replace({ url, preserveScroll: true, preserveState: true, preserveFlash: true });
    }

    get #storageKey(): string {
        return STORAGE_PREFIX + (this.options.storageKey ?? this.options.url);
    }

    /**
     * write the browser's choices
     */
    #store() {
        if (typeof localStorage === 'undefined') return;
        const state: StoredState = {
            columns: this.columnVisibility,
            views: this.views,
            refresh: this.refresh,
        };
        try {
            localStorage.setItem(this.#storageKey, JSON.stringify(state));
        } catch {
            /** storage full or blocked: the choice lasts for this page only */
        }
    }
}

/**
 * the accessor object behind `Table.query`
 */
function queryOf<TRow>(table: Table<TRow>): Record<string, unknown> {
    return {
        get search(): string {
            return table.search;
        },
        set search(value: unknown) {
            table.setSearch(typeof value === 'string' ? value : '');
        },
        get perPage(): string {
            return String(table.perPage);
        },
        set perPage(value: unknown) {
            table.setPerPage(Number(value) || table.perPageOptions[0]);
        },
        get archive(): boolean {
            return table.archive;
        },
        set archive(value: unknown) {
            table.setArchive(value === true);
        },
    };
}

/**
 * whether a filter value counts as "not set"
 */
function isEmpty(value: FilterValue): boolean {
    return value === null || value === undefined || value === '';
}

/**
 * a filter value as compared by the dirty check: empty values are all alike, the rest compare as text
 */
function normalize(value: FilterValue): string {
    if (isEmpty(value)) return '';
    return typeof value === 'boolean' ? (value ? 'true' : 'false') : String(value);
}

/**
 * read a (dot-path) field of a row
 */
export function cellValue(row: unknown, key: string): unknown {
    let value: unknown = row;
    for (const segment of key.split('.')) {
        if (value === null || typeof value !== 'object') return undefined;
        value = (value as Record<string, unknown>)[segment];
    }
    return value;
}

/**
 * the text of a cell: the column's formatter, else the raw value ('' when empty)
 */
export function cellText<TRow>(column: TableColumn<TRow>, row: TRow): string {
    if (column.text) return column.text(row);
    const value = cellValue(row, column.key);
    if (column.format) return column.format(value, row);
    if (value === null || value === undefined) return '';
    return typeof value === 'object' ? JSON.stringify(value) : String(value as string | number | boolean);
}

/**
 * useTable — a server-side table bound to the helios-style JSON endpoints of a module:
 * `GET <url>/table?page=&perPage=&search=&sortColumn=&sortDir=&archive=0|1&<filters>` answering
 * `{ success: true, data: <LengthAwarePaginator>, summary: { unfiltered, totals } }`, and
 * `GET <url>/export?format=csv|xlsx&<same view>`.
 * Call it during component init: it reads the initial view from the address bar, loads once mounted, and keeps the
 * address bar on the current view after every load (`syncUrl: false` turns both off, e.g. for a second table on a page).
 * See components/table/DataTable.svelte for a full page example.
 *
 * ```ts
 * const table = useTable<Row>({ url: '/operator', filters: { active: '' }, filterLabels: { active: 'common.status' } });
 * ```
 */
export function useTable<TRow>(options: UseTableOptions<TRow>): Table<TRow> {
    const table = new Table<TRow>(options);

    onMount(() => {
        table.restore();
        if (options.syncUrl !== false) table.readUrl(window.location.search);
        if (options.autoload !== false) void table.load();
        return table.dispose;
    });

    return table;
}
