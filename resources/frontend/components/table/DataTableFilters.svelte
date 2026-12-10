<!--
@component
DataTableFilters — the filter panel above the table: title with the active count and the defaults hint, saved
views, a collapse toggle (remembered), the page's fields in a 4-column grid, and a footer with the "Archived" switch
(soft-deleting modules; it reloads at once), the changes not applied yet, "Reset to defaults" and "Apply filters"
(Ctrl + Enter).
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import DataTableViews from './DataTableViews.svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Kbd, KbdGroup } from '@/frontend/components/ui/kbd';
    import { Label } from '@/frontend/components/ui/label';
    import { Switch } from '@/frontend/components/ui/switch';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        fields: Snippet<[Table<TRow>]>;
        /** a short note after the title, such as the defaults ("Defaults: today · accepted") */
        hint?: string;
        /** show the "Archived" switch in the footer */
        archivable?: boolean;
    }

    /**
     * define props
     */
    let { table, fields, hint, archivable = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const id = $props.id();

    /**
     * apply the draft
     */
    function submit(event: SubmitEvent) {
        event.preventDefault();
        table.applyFilters();
    }
</script>

<section class="data-table-filters" data-state={table.filtersOpen ? 'open' : 'closed'}>
    <div class="data-table-filters-head">
        <div class="data-table-filters-title">
            <Icon name="list-filter" />
            <span>{t('table.filters')}</span>
            {#if table.activeFilters}
                <Badge variant="secondary" class="data-table-count">{t('table.activeCount', { count: table.activeFilters })}</Badge>
            {/if}
            {#if hint}
                <span class="data-table-filters-hint">{hint}</span>
            {/if}
        </div>
        <div class="data-table-filters-tools">
            <DataTableViews {table} />
            <Button
                variant="ghost"
                size="icon-sm"
                aria-expanded={table.filtersOpen}
                aria-controls="{id}-form"
                aria-label={t(table.filtersOpen ? 'table.collapse' : 'table.expand')}
                onclick={() => table.setFiltersOpen(!table.filtersOpen)}
            >
                <Icon name={table.filtersOpen ? 'chevron-up' : 'chevron-down'} />
            </Button>
        </div>
    </div>
    {#if table.filtersOpen}
        <form id="{id}-form" class="data-table-filters-form" onsubmit={submit}>
            <div class="data-table-filters-grid">
                {@render fields(table)}
            </div>
            <div class="data-table-filters-foot">
                <div class="data-table-filters-status">
                    {#if archivable}
                        <div class="data-table-archive">
                            <Switch id="{id}-archive" checked={table.archive} onCheckedChange={(checked) => table.setArchive(checked)} />
                            <Label for="{id}-archive">{t('table.archived')}</Label>
                        </div>
                    {/if}
                    <span class="data-table-pending">
                        {#if table.dirty}
                            <span class="data-table-dirty"></span>
                            {t('table.pending', { count: table.dirtyKeys.length })}
                        {/if}
                    </span>
                </div>
                <div class="data-table-filters-actions">
                    <Button type="button" variant="ghost" size="sm" onclick={table.resetFilters}>
                        <Icon name="rotate-ccw" />
                        {t('table.resetDefaults')}
                    </Button>
                    <Button type="submit" size="sm">
                        {t('table.applyFilters')}
                        <KbdGroup class="data-table-kbd-inverse">
                            <Kbd>Ctrl</Kbd>
                            <Kbd>↵</Kbd>
                        </KbdGroup>
                    </Button>
                </div>
            </div>
        </form>
    {/if}
</section>
