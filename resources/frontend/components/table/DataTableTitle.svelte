<!--
@component
DataTableTitle — the head of the table card: a table icon, the title and the number of rows (before filters) on the left; saved
views, the archive toggle (soft-deleting modules) and the page's buttons (the `toolbar` snippet: Add, ...) on the right.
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

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        /** the card title (default "All records") */
        title?: string;
        /** show the archive toggle */
        archivable?: boolean;
        /** the page's buttons, right-aligned */
        toolbar?: Snippet<[Table<TRow>]>;
    }

    /**
     * define props
     */
    let { table, title, archivable = false, toolbar }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const count = $derived(table.summary.unfiltered ?? table.meta.total);
    const archiveLabel = $derived(t(table.archive ? 'table.showLive' : 'table.showArchived'));
</script>

<div class="data-table-title">
    <div class="data-table-title-text">
        <Icon name="tabler:table" class="data-table-title-icon" />
        <h2>{title ?? t('table.records')}</h2>
        {#if table.loaded}
            <Badge variant="secondary" class="data-table-title-count">{table.formatNumber(count)}</Badge>
        {/if}
        {#if table.archive}
            <Badge variant="outline" class="data-table-title-archive">
                <Icon name="tabler:archive" />
                {t('table.archived')}
            </Badge>
        {/if}
    </div>
    <div class="data-table-title-tools">
        <DataTableViews {table} />
        {#if archivable}
            <Button
                variant={table.archive ? 'secondary' : 'outline'}
                size="icon-sm"
                class="data-table-archive-toggle"
                aria-pressed={table.archive}
                aria-label={archiveLabel}
                title={archiveLabel}
                onclick={() => table.setArchive(!table.archive)}
            >
                <Icon name={table.archive ? 'tabler:archive-off' : 'tabler:archive'} />
            </Button>
        {/if}
        {#if toolbar}
            <span class="data-table-sep"></span>
            {@render toolbar(table)}
        {/if}
    </div>
</div>
