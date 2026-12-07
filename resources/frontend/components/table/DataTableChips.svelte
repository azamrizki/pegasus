<!--
@component
DataTableChips — "Showing results for" followed by one chip per applied filter (× drops it) and "Clear all".
On mobile the chips stay on one line and scroll sideways.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        scroll?: boolean;
    }

    /**
     * define props
     */
    let { table, scroll = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<div class="data-table-chips" data-scroll={scroll || undefined}>
    {#if !scroll}
        <span class="data-table-chips-lead">{t('table.resultsFor')}</span>
    {/if}
    {#each table.chips as chip (chip.key)}
        <span class="data-table-chip">
            <span class="data-table-chip-label">{chip.label}</span>
            <span class="data-table-chip-value">{chip.value}</span>
            <button type="button" aria-label={t('table.removeFilter', { name: chip.label })} onclick={() => table.removeFilter(chip.key)}>
                <Icon name="x" />
            </button>
        </span>
    {/each}
    <button type="button" class="data-table-link" onclick={table.clearFilters}>{t('table.clearAll')}</button>
</div>
