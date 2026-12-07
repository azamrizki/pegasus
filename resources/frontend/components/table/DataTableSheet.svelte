<!--
@component
DataTableSheet — the mobile "Filter" button (with the active count) and its "Filter & sort" bottom sheet: the
page's filter fields stacked, sort column and direction, rows per page and the archive switch. Nothing reloads until "Show results"; "Reset" goes back to the
default filters.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { SortDir, Table, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Label } from '@/frontend/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';
    import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle, SheetTrigger } from '@/frontend/components/ui/sheet';
    import { Switch } from '@/frontend/components/ui/switch';
    import { ToggleGroup, ToggleGroupItem } from '@/frontend/components/ui/toggle-group';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        columns: TableColumn<TRow>[];
        fields?: Snippet<[Table<TRow>]>;
        archivable?: boolean;
        hint?: string;
    }

    /**
     * define props
     */
    let { table, columns, fields, archivable = false, hint }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Sort, page size and archive are drafts too: they are copied from the table each time the sheet opens.
     */
    const id = $props.id();
    const sortable = $derived(columns.filter((column) => column.sortable !== false));
    let open = $state(false);
    let sortColumn = $state('');
    let sortDir = $state<SortDir>('desc');
    let perPage = $state('25');
    let archive = $state(false);

    /**
     * copy the current view into the drafts when the sheet opens; closing throws the filter draft away
     */
    function onOpenChange(next: boolean) {
        if (next) {
            sortColumn = table.sortColumn;
            sortDir = table.sortDir;
            perPage = String(table.perPage);
            archive = table.archive;
        } else {
            table.discardFilters();
        }
    }

    /**
     * apply everything at once and close
     */
    function submit(event: SubmitEvent) {
        event.preventDefault();
        table.sortColumn = sortColumn;
        table.sortDir = sortDir;
        table.perPage = Number(perPage);
        table.archive = archive;
        table.applyFilters();
        open = false;
    }

    /**
     * back to the default filters and close
     */
    function reset() {
        table.resetFilters();
        open = false;
    }
</script>

<Sheet bind:open {onOpenChange}>
    <SheetTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="outline" size="sm" class="data-table-grow">
                <Icon name="list-filter" />
                {t('table.filter')}
                {#if table.activeFilters}
                    <Badge variant="secondary" class="data-table-count">{table.activeFilters}</Badge>
                {/if}
            </Button>
        {/snippet}
    </SheetTrigger>
    <SheetContent side="bottom" class="data-table-sheet">
        <form class="data-table-sheet-form" onsubmit={submit}>
            <SheetHeader>
                <SheetTitle>{t('table.filterSort')}</SheetTitle>
                <SheetDescription>
                    {t('table.activeCount', { count: table.activeFilters })}{hint ? ` · ${hint}` : ''}
                </SheetDescription>
            </SheetHeader>
            <div class="data-table-sheet-body">
                {#if fields}
                    {@render fields(table)}
                {/if}
                <div class="data-table-filter">
                    <div class="data-table-filter-label">
                        <Label for="{id}-sort">{t('table.sortLabel')}</Label>
                    </div>
                    <div class="data-table-sheet-row">
                        <Select bind:value={sortColumn}>
                            <SelectTrigger id="{id}-sort" class="data-table-grow">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {#each sortable as column (column.key)}
                                    <SelectItem value={column.sortKey ?? column.key}>{t(column.label)}</SelectItem>
                                {/each}
                            </SelectContent>
                        </Select>
                        <ToggleGroup type="single" variant="outline" value={sortDir} onValueChange={(value) => value && (sortDir = value as SortDir)}>
                            <ToggleGroupItem value="asc" aria-label={t('table.ascending')}>
                                <Icon name="arrow-up" />
                            </ToggleGroupItem>
                            <ToggleGroupItem value="desc" aria-label={t('table.descending')}>
                                <Icon name="arrow-down" />
                            </ToggleGroupItem>
                        </ToggleGroup>
                    </div>
                </div>
                <div class="data-table-filter">
                    <div class="data-table-filter-label">
                        <Label for="{id}-rows">{t('table.perPage')}</Label>
                    </div>
                    <Select bind:value={perPage}>
                        <SelectTrigger id="{id}-rows" class="data-table-grow">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {#each table.perPageOptions as size (size)}
                                <SelectItem value={String(size)}>{size}</SelectItem>
                            {/each}
                        </SelectContent>
                    </Select>
                </div>
                {#if archivable}
                    <div class="data-table-archive">
                        <Switch id="{id}-archive" bind:checked={archive} />
                        <Label for="{id}-archive">{t('table.archive')}</Label>
                    </div>
                {/if}
            </div>
            <SheetFooter class="data-table-sheet-foot">
                <Button type="button" variant="outline" onclick={reset}>
                    <Icon name="rotate-ccw" />
                    {t('table.filterReset')}
                </Button>
                <Button type="submit" class="data-table-grow">{t('table.showResults')}</Button>
            </SheetFooter>
        </form>
    </SheetContent>
</Sheet>
