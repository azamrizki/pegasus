<!--
@component
DataTableFilters — the filter panel above the table: title with the active count and the defaults hint, saved
views, a collapse toggle (remembered), the page's filter elements in a FieldScope grid over the draft
(`table.filters`), each marked with a dot while it differs from the applied filters, and a footer with the "Archived"
switch (soft-deleting modules; it reloads at once), the changes not applied yet, "Reset to defaults" and
"Apply filters" (Enter in a field, or Ctrl + Enter).
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import DataTableViews from './DataTableViews.svelte';
    import { ButtonElement, FieldScope, SwitchElement } from '@/frontend/components/form';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Kbd, KbdGroup } from '@/frontend/components/ui/kbd';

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
    const scope = `${id}-filters`;

    /**
     * apply the draft
     */
    function submit(event: SubmitEvent) {
        event.preventDefault();
        table.applyFilters();
    }

    /**
     * Put `data-dirty` on the fields whose filter differs from the applied one (the dot after their label). A field is
     * found by its control id (`<scope>-<name>`), else by a control named after the filter. Runs again when the
     * changed keys do.
     */
    function markDirty(node: HTMLElement) {
        const keys = table.dirtyKeys;
        for (const field of node.querySelectorAll('.form-field[data-dirty]')) field.removeAttribute('data-dirty');
        for (const key of keys) {
            const control = node.querySelector(`#${CSS.escape(`${scope}-${key.replace(/[^\w-]+/g, '-')}`)}`) ?? node.querySelector(`[name="${CSS.escape(key)}"]`);
            control?.closest('.form-field')?.setAttribute('data-dirty', '');
        }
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
        <form id="{id}-form" class="data-table-filters-form" onsubmit={submit} {@attach markDirty}>
            <FieldScope value={table.filters} layout="grid" id={scope} class="data-table-filters-grid">
                {@render fields(table)}
            </FieldScope>
            <div class="data-table-filters-foot">
                <div class="data-table-filters-status">
                    {#if archivable}
                        <FieldScope value={table.query} layout="stack" id="{id}-archive" class="data-table-scope">
                            <SwitchElement name="archive" class="data-table-archive" label={t('table.archived')} />
                        </FieldScope>
                    {/if}
                    <span class="data-table-pending">
                        {#if table.dirty}
                            <span class="data-table-dirty"></span>
                            {t('table.pending', { count: table.dirtyKeys.length })}
                        {/if}
                    </span>
                </div>
                <div class="data-table-filters-actions">
                    <ButtonElement variant="ghost" size="sm" icon="rotate-ccw" label={t('table.resetDefaults')} onclick={table.resetFilters} />
                    <ButtonElement submit size="sm" label={t('table.applyFilters')}>
                        <KbdGroup class="data-table-kbd-inverse">
                            <Kbd>Ctrl</Kbd>
                            <Kbd>↵</Kbd>
                        </KbdGroup>
                    </ButtonElement>
                </div>
            </div>
        </form>
    {/if}
</section>
