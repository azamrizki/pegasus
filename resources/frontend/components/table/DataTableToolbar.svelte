<!--
@component
DataTableToolbar — the top row of the table card: search (`/` focuses it), rows per page, the Columns menu, the
archive switch, the share menu (export, copy rows, copy link), reload with auto refresh, then the page's buttons.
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
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Kbd } from '@/frontend/components/ui/kbd';
    import { Label } from '@/frontend/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';
    import { Switch } from '@/frontend/components/ui/switch';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        columns: TableColumn<TRow>[];
        searchable?: boolean;
        searchPlaceholder?: string;
        exportable?: boolean;
        archivable?: boolean;
        toolbar?: Snippet<[Table<TRow>]>;
        oncopyrows: () => void;
        oncopylink: () => void;
        search?: HTMLInputElement | null;
    }

    /**
     * define props
     */
    let { table, columns, searchable = true, searchPlaceholder, exportable = false, archivable = false, toolbar, oncopyrows, oncopylink, search = $bindable(null) }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const id = $props.id();
</script>

<div class="data-table-toolbar">
    {#if searchable}
        <InputGroup class="data-table-search">
            <InputGroupInput
                bind:ref={search}
                type="search"
                value={table.search}
                oninput={(event) => table.setSearch(event.currentTarget.value)}
                placeholder={searchPlaceholder ?? t('table.search')}
                aria-label={t('table.search')}
            />
            <InputGroupAddon>
                <Icon name="search" />
            </InputGroupAddon>
            <InputGroupAddon align="inline-end" class="data-table-search-key">
                <Kbd>/</Kbd>
            </InputGroupAddon>
        </InputGroup>
    {/if}
    <div class="data-table-tools">
        <div class="data-table-per-page">
            <Label for="{id}-rows">{t('table.rows')}</Label>
            <Select value={String(table.perPage)} onValueChange={(value) => table.setPerPage(Number(value))}>
                <SelectTrigger size="sm" class="data-table-per-page-trigger" id="{id}-rows">
                    <SelectValue placeholder={String(table.perPage)} />
                </SelectTrigger>
                <SelectContent>
                    {#each table.perPageOptions as size (size)}
                        <SelectItem value={String(size)}>{size}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>
        <DataTableColumns {table} {columns} />
        {#if archivable}
            <div class="data-table-archive">
                <Switch id="{id}-archive" checked={table.archive} onCheckedChange={(checked) => table.setArchive(checked)} />
                <Label for="{id}-archive">{t('table.archived')}</Label>
            </div>
        {/if}
        <DataTableExport {exportable} ondownload={table.download} {oncopyrows} {oncopylink} />
        <DataTableRefresh {table} />
        {@render toolbar?.(table)}
    </div>
</div>
