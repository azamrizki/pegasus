<!--
@component
DataTableInfo — the bar above and below the rows: "Showing 51–75 of 12,480 · filtered from 48,210 · Ctrl ↵ reload"
and the pager. While rows are selected it turns into the bulk bar: the selection checkbox, the count, the page's
bulk buttons, "Copy selected" and "Clear".
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { RowKey, Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import DataTablePager from './DataTablePager.svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Kbd, KbdGroup } from '@/frontend/components/ui/kbd';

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

<div class="data-table-info" data-where={where}>
    {#if bulkMode}
        <div class="data-table-info-main data-table-bulk">
            <Checkbox
                checked={table.allSelected || 'indeterminate'}
                onCheckedChange={(checked) => (checked === true ? table.toggleAll(true) : table.clearSelection())}
                aria-label={t('table.selectAll')}
            />
            <span class="data-table-bulk-count">{t('table.selectedCount', { count: table.selection.size })}</span>
            {@render bulk?.({ rows: table.selectedRows, keys: table.selectedKeys, clear: table.clearSelection })}
            <Button variant="outline" size="sm" onclick={oncopyselected}>
                <Icon name="tabler:copy" />
                <span class="data-table-button-label">{t('table.copySelected')}</span>
            </Button>
            <button type="button" class="data-table-link" onclick={table.clearSelection}>{t('table.clear')}</button>
        </div>
    {:else}
        <div class="data-table-info-main">
            {#if meta.total}
                <span>
                    {#each parts as part, index (index)}
                        {#if part.bold}<b>{part.text}</b>{:else}{part.text}{/if}
                    {/each}
                </span>
            {:else}
                <span>{t('table.noRows')}</span>
            {/if}
            {#if table.summary.unfiltered !== null && table.summary.unfiltered !== meta.total}
                <span class="data-table-sep"></span>
                <span class="data-table-muted">{t('table.filteredFrom', { count: table.formatNumber(table.summary.unfiltered) })}</span>
            {/if}
            <span class="data-table-sep data-table-hint"></span>
            <span class="data-table-muted data-table-hint">
                <KbdGroup>
                    <Kbd>Ctrl</Kbd>
                    <Kbd>↵</Kbd>
                </KbdGroup>
                {t('table.reloadHint')}
            </span>
        </div>
    {/if}
    <DataTablePager {table} />
</div>
