<!--
@component
DataTableSheet — the mobile "Filter" button (with the active count) and its "Filter & sort" bottom sheet: the
page's filter elements stacked in a FieldScope over the draft (`table.filters`), then sort column and direction, rows
per page and the archive switch in a FieldScope over their own draft. Nothing reloads until "Show results"; "Reset"
goes back to the default filters.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { SortDir, Table, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { ButtonElement, FieldScope, SelectElement, SwitchElement, ToggleGroupElement } from '@/frontend/components/form';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle, SheetTrigger } from '@/frontend/components/ui/sheet';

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
    const sortOptions = $derived(columns.filter((column) => column.sortable !== false).map((column) => ({ value: column.sortKey ?? column.key, label: t(column.label) })));
    const directions = $derived([
        { value: 'asc', label: t('table.ascending') },
        { value: 'desc', label: t('table.descending') },
    ]);
    const sizes = $derived(table.perPageOptions.map((size) => ({ value: String(size), label: String(size) })));
    const draft = $state({ sortColumn: '', sortDir: 'desc', perPage: '25', archive: false });
    let open = $state(false);

    /**
     * copy the current view into the drafts when the sheet opens; closing throws the filter draft away
     */
    function onOpenChange(next: boolean) {
        if (next) {
            draft.sortColumn = table.sortColumn;
            draft.sortDir = table.sortDir;
            draft.perPage = String(table.perPage);
            draft.archive = table.archive;
        } else {
            table.discardFilters();
        }
    }

    /**
     * apply everything at once and close
     */
    function submit(event: SubmitEvent) {
        event.preventDefault();
        table.sortColumn = draft.sortColumn || table.sortColumn;
        table.sortDir = (draft.sortDir === 'asc' ? 'asc' : 'desc') satisfies SortDir;
        table.perPage = Number(draft.perPage) || table.perPage;
        table.archive = draft.archive;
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
                    <FieldScope value={table.filters} layout="stack" id="{id}-filters">
                        {@render fields(table)}
                    </FieldScope>
                {/if}
                <FieldScope value={draft} layout="stack" id="{id}-view">
                    <div class="data-table-sheet-row">
                        <SelectElement name="sortColumn" class="data-table-grow" label={t('table.sortLabel')} options={sortOptions} />
                        <ToggleGroupElement name="sortDir" variant="outline" options={directions} />
                    </div>
                    <SelectElement name="perPage" label={t('table.perPage')} options={sizes} />
                    {#if archivable}
                        <SwitchElement name="archive" label={t('table.archive')} />
                    {/if}
                </FieldScope>
            </div>
            <SheetFooter class="data-table-sheet-foot">
                <ButtonElement variant="outline" icon="rotate-ccw" label={t('table.filterReset')} onclick={reset} />
                <ButtonElement submit class="data-table-grow" label={t('table.showResults')} />
            </SheetFooter>
        </form>
    </SheetContent>
</Sheet>
