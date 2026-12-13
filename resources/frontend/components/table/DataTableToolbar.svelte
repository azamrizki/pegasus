<!--
@component
DataTableToolbar — the toolbar of the table card, the row that sticks below the app header while the page scrolls.
Left: the ⚙ menu (columns, auto refresh), rows per page, reload, Export. Right: the search (`/` focuses it), the
Filter button, which opens or closes the filter panel and shows how many filters are applied, and Share, which copies
the link to this view (the address bar follows the view, see useTable). The search and rows per page are form elements
in a FieldScope over `table.query`.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import DataTableExport from './DataTableExport.svelte';
    import DataTableRefresh from './DataTableRefresh.svelte';
    import DataTableSettings from './DataTableSettings.svelte';
    import { FieldScope, SelectElement, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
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
        /** show the Filter button (the page has filters) */
        filterable?: boolean;
        /** whether the filter panel shows (in place or floating) */
        filtersShown?: boolean;
        /** the id of the filter panel, for aria-controls */
        filtersId?: string;
        ontogglefilters?: () => void;
        oncopyrows: () => void;
        oncopylink: () => void;
    }

    /**
     * define props
     */
    let {
        table,
        columns,
        scope,
        searchable = true,
        searchPlaceholder,
        exportable = false,
        filterable = false,
        filtersShown = false,
        filtersId,
        ontogglefilters,
        oncopyrows,
        oncopylink,
    }: Props = $props();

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
        <div class="data-table-tools">
            <DataTableSettings {table} {columns} />
            <SelectElement name="perPage" size="sm" class="data-table-per-page" options={sizes} ariaLabel={t('table.perPage')} />
            <DataTableRefresh {table} />
            <DataTableExport {exportable} ondownload={table.download} {oncopyrows} />
        </div>
        <div class="data-table-tools data-table-tools-end">
            {#if searchable}
                <TextElement name="search" type="search" class="data-table-search" prefix="icon:search" placeholder={searchPlaceholder ?? t('table.search')} ariaLabel={t('table.search')} autocomplete="off">
                    <Kbd class="data-table-search-key">/</Kbd>
                </TextElement>
            {/if}
            {#if filterable}
                <Button
                    variant="outline"
                    size="sm"
                    class="data-table-filter-toggle"
                    data-state={filtersShown ? 'open' : 'closed'}
                    aria-expanded={filtersShown}
                    aria-controls={filtersId}
                    title={t(filtersShown ? 'table.collapse' : 'table.expand')}
                    onclick={ontogglefilters}
                >
                    <Icon name="list-filter" />
                    <span class="data-table-button-label">{t('table.filters')}</span>
                    {#if table.activeFilters}
                        <span class="data-table-filter-count">{table.activeFilters}</span>
                    {/if}
                    <Icon name={filtersShown ? 'chevron-up' : 'chevron-down'} class="data-table-chevron" />
                </Button>
            {/if}
            <Button variant="outline" size="sm" class="data-table-share" aria-label={t('table.copyLink')} title={t('table.copyLink')} onclick={oncopylink}>
                <Icon name="share" />
                <span class="data-table-button-label">{t('table.share')}</span>
            </Button>
        </div>
    </div>
</FieldScope>
