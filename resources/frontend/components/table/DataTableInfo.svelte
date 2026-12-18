<!--
@component
DataTableInfo — the bar above and below the rows, with the pager on the right. Above: "Showing 51–75 of 12,480 ·
filtered from 48,210", with the chips of the applied filters in their own bordered row over it; below (the bar that sticks to the bottom of the screen):
the same count. With `selectable`, both turn into the bulk bar while rows are selected: the selection checkbox, the
count (and how many rows of the page cannot be selected), the page's bulk buttons, "Copy selected" and "Clear".
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { RowKey, Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import DataTableCheckbox from './DataTableCheckbox.svelte';
    import DataTableChips from './DataTableChips.svelte';
    import DataTablePager from './DataTablePager.svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface BulkContext {
        rows: TRow[];
        keys: RowKey[];
        clear: () => void;
    }

    interface Props {
        table: Table<TRow>;
        selectable?: boolean;
        bulk?: Snippet<[BulkContext]>;
        oncopyselected: () => void;
        where?: 'top' | 'bottom';
    }

    /**
     * define props
     */
    let { table, selectable = false, bulk, oncopyselected, where = 'top' }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * "Showing {range} of {total}" is split around its placeholders so the numbers can be bold.
     */
    const meta = $derived(table.meta);
    const parts = $derived(
        t('table.showing')
            .split(/(\{range\}|\{total\})/)
            .filter(Boolean)
            .map((part) => {
                if (part === '{range}') return { bold: true, text: `${table.formatNumber(meta.from ?? 0)}–${table.formatNumber(meta.to ?? 0)}` };
                if (part === '{total}') return { bold: true, text: table.formatNumber(meta.total) };
                return { bold: false, text: part };
            }),
    );
    const bulkMode = $derived(selectable && table.selection.size > 0);
</script>

{#if where === 'top' && table.chips.length}
    <div class="data-table-filter-row">
        <span class="data-table-filter-row-label">{t('table.filters')}</span>
        <DataTableChips {table} />
    </div>
{/if}
<div class="data-table-info" data-where={where}>
    {#if bulkMode}
        <div class="data-table-info-main data-table-bulk">
            <DataTableCheckbox
                checked={table.allSelected || 'indeterminate'}
                label={t('table.selectAll')}
                onchange={(checked) => (checked ? table.toggleAll(true) : table.clearSelection())}
            />
            <span class="data-table-bulk-count">{t('table.selectedCount', { count: table.selection.size })}</span>
            {#if table.lockedCount}
                <span class="data-table-locked"><Icon name="tabler:lock" />{t('table.lockedCount', { count: table.lockedCount })}</span>
            {/if}
            {@render bulk?.({ rows: table.selectedRows, keys: table.selectedKeys, clear: table.clearSelection })}
            <Button variant="outline" size="sm" onclick={oncopyselected}>
                <Icon name="tabler:copy" />
                <span class="data-table-button-label">{t('table.copySelected')}</span>
            </Button>
            <span class="data-table-sep"></span>
            <button type="button" class="data-table-link" onclick={table.clearSelection}>{t('table.clear')}</button>
        </div>
    {:else}
        <div class="data-table-info-main">
            {#if meta.total}
                <span class="data-table-range">
                    {#each parts as part, index (index)}
                        {#if part.bold}<b>{part.text}</b>{:else}{part.text}{/if}
                    {/each}
                </span>
            {:else}
                <span>{t('table.noRows')}</span>
            {/if}
            {#if table.summary.unfiltered !== null && table.summary.unfiltered !== meta.total}
                <span class="data-table-muted">· {t('table.filteredFrom', { count: table.formatNumber(table.summary.unfiltered) })}</span>
            {/if}
        </div>
    {/if}
    <DataTablePager {table} />
</div>
