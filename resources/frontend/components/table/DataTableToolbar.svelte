<!--
@component
DataTableToolbar — the top row of the table card: search (`/` focuses it), rows per page, the Columns menu, the
archive switch, the share menu (export, copy rows, copy link), reload with auto refresh, then the page's buttons.
The search, rows per page and archive switch are form elements in a FieldScope over `table.query`.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Table, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import DataTableColumns from './DataTableColumns.svelte';
    import DataTableExport from './DataTableExport.svelte';
    import DataTableRefresh from './DataTableRefresh.svelte';
    import { FieldScope, SelectElement, SwitchElement, TextElement } from '@/frontend/components/form';
    import { Label } from '@/frontend/components/form/controls/label';
    import { Kbd } from '@/frontend/components/ui/kbd';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        columns: TableColumn<TRow>[];
        /** the FieldScope id: the search input's id is `<scope>-search` */
        scope: string;
        searchable?: boolean;
        searchPlaceholder?: string;
        exportable?: boolean;
        archivable?: boolean;
        toolbar?: Snippet<[Table<TRow>]>;
        oncopyrows: () => void;
        oncopylink: () => void;
    }

    /**
     * define props
     */
    let { table, columns, scope, searchable = true, searchPlaceholder, exportable = false, archivable = false, toolbar, oncopyrows, oncopylink }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const sizes = $derived(table.perPageOptions.map((size) => ({ value: String(size), label: String(size) })));
</script>

<FieldScope value={table.query} layout="stack" id={scope} class="data-table-scope">
    <div class="data-table-toolbar">
        {#if searchable}
            <TextElement name="search" type="search" class="data-table-search" prefix="icon:search" placeholder={searchPlaceholder ?? t('table.search')} ariaLabel={t('table.search')} autocomplete="off">
                <Kbd class="data-table-search-key">/</Kbd>
            </TextElement>
        {/if}
        <div class="data-table-tools">
            <div class="data-table-per-page">
                <Label for="{scope}-perPage">{t('table.rows')}</Label>
                <SelectElement name="perPage" size="sm" class="data-table-per-page-select" options={sizes} />
            </div>
            <DataTableColumns {table} {columns} />
            {#if archivable}
                <SwitchElement name="archive" class="data-table-archive" label={t('table.archived')} />
            {/if}
            <DataTableExport {exportable} ondownload={table.download} {oncopyrows} {oncopylink} />
            <DataTableRefresh {table} />
            {@render toolbar?.(table)}
        </div>
    </div>
</FieldScope>
