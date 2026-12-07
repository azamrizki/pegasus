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

/** what a cell snippet (and the row actions snippet) receives */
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
 * - `cell`: a snippet for custom content; without it the raw value is shown verbatim (dates included), `—` when empty.
 * - `class` / `headClass`: extra classes on the cells / the header cell; `hideOnMobile` drops the field from the cards.
 */
export interface TableColumn<TRow> {
    key: string;
    label: string;
    sortable?: boolean;
    sortKey?: string;
    cell?: Snippet<[TableCellContext<TRow>]>;
    class?: string;
    headClass?: string;
    hideOnMobile?: boolean;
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
    /** initial filter values; every non-empty one is sent as a query parameter of its own */
    filters?: Record<string, FilterValue>;
    /** the row identity used for selection (default `row.id`) */
    rowKey?: (row: TRow) => RowKey;
    /** whether a row can be selected for bulk actions (default: every row) */
    canSelect?: (row: TRow) => boolean;
    /** load on mount (default true) */
    autoload?: boolean;
}

interface TableResponse<TRow> {
    success?: boolean;
    data?: TablePage & { data: TRow[] };
    message?: string;
}

/**
 * define variable
 */
const RESERVED = ['page', 'perPage', 'search', 'sortColumn', 'sortDir', 'archive', 'format'];
const SEARCH_DEBOUNCE = 350;

/**
 * Table — the state of one server-side table: query (search, sort, paging, filters, archive), the current page of
 * rows, and the row selection. Created by useTable(); handed to `<DataTable {table}>`.
 */
export class Table<TRow> {
    readonly options: UseTableOptions<TRow>;
    readonly perPageOptions: number[];

    rows = $state.raw<TRow[]>([]);
    meta = $state.raw<TablePage>({ current_page: 1, last_page: 1, per_page: 25, total: 0, from: null, to: null });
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

    selection = $state.raw<Map<RowKey, TRow>>(new Map());

    readonly selectedRows = $derived([...this.selection.values()]);
    readonly selectedKeys = $derived([...this.selection.keys()]);
    readonly selectableRows = $derived(this.rows.filter((row) => this.canSelect(row)));
    readonly allSelected = $derived(
        this.selectableRows.length > 0 && this.selectableRows.every((row) => this.isSelected(row)),
    );
    readonly someSelected = $derived(this.selection.size > 0 && !this.allSelected);
    readonly activeFilters = $derived(Object.values(this.filters).filter((value) => !isEmpty(value)).length);

    #controller: AbortController | null = null;
    #timer: ReturnType<typeof setTimeout> | null = null;
    #t = useI18n().t;
    #toast = useToast();

    constructor(options: UseTableOptions<TRow>) {
        this.options = options;
        this.perPageOptions = options.perPageOptions ?? [25, 50, 100, 200, 500];
        this.sortColumn = options.sortColumn ?? 'created_at';
        this.sortDir = options.sortDir ?? 'desc';
        this.perPage = options.perPage ?? this.perPageOptions[0];
        this.filters = { ...options.filters };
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
     * the query describing the current view; exports leave out the paging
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
        params.set('archive', this.archive ? '1' : '0');
        for (const [key, value] of Object.entries(this.filters)) {
            if (!isEmpty(value)) params.set(key, typeof value === 'boolean' ? (value ? '1' : '0') : String(value));
        }
        return params;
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
        if (params.get('archive') === '1') this.archive = true;
        for (const [key, value] of params) {
            if (!RESERVED.includes(key)) this.filters[key] = value;
        }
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
            this.selection = new Map();
            this.failed = false;
            this.loaded = true;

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
     * open a page, clamped to the existing ones
     */
    goTo = (page: number) => {
        const next = Math.max(1, Math.min(page, this.meta.last_page || 1));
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
     * merge filter values (when given) and load the first page
     */
    applyFilters = (values: Record<string, FilterValue> = {}) => {
        this.filters = { ...this.filters, ...values };
        this.page = 1;
        void this.load();
    };

    /**
     * clear every filter and load the first page
     */
    resetFilters = () => {
        this.filters = Object.fromEntries(Object.keys(this.filters).map((key) => [key, undefined]));
        this.page = 1;
        void this.load();
    };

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
     * the identity of a row
     */
    keyOf = (row: TRow): RowKey => this.options.rowKey?.(row) ?? (row as { id: RowKey }).id;

    /**
     * whether a row may be selected
     */
    canSelect = (row: TRow): boolean => this.options.canSelect?.(row) ?? true;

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
     * drop the selection
     */
    clearSelection = () => {
        this.selection = new Map();
    };

    /**
     * stop the pending search and request (the page is going away)
     */
    dispose = () => {
        if (this.#timer) clearTimeout(this.#timer);
        this.#controller?.abort();
    };
}

/**
 * whether a filter value counts as "not set"
 */
function isEmpty(value: FilterValue): boolean {
    return value === null || value === undefined || value === '';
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
 * useTable — a server-side table bound to the helios-style JSON endpoints of a module:
 * `GET <url>/table?page=&perPage=&search=&sortColumn=&sortDir=&archive=0|1&<filters>` answering
 * `{ success: true, data: <LengthAwarePaginator> }`, and `GET <url>/export?format=csv|xlsx&<same view>`.
 * Call it during component init: it reads the initial view from the address bar and loads once mounted.
 * See components/table/DataTable.svelte for a full page example.
 */
export function useTable<TRow>(options: UseTableOptions<TRow>): Table<TRow> {
    const table = new Table<TRow>(options);

    onMount(() => {
        table.readUrl(window.location.search);
        if (options.autoload !== false) void table.load();
        return table.dispose;
    });

    return table;
}
