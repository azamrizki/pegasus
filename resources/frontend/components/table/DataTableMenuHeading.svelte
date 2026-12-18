<!--
@component
DataTableMenuHeading — the top of a row's menu (the ⋯ menu and the right-click menu): "Row #12 — operator", the row's
number on the page's numbering, then the page's `rowLabel` for it, and a separator.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { DropdownMenuLabel, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        row: TRow;
        index: number;
        rowLabel?: (row: TRow) => string | null | undefined;
    }

    /**
     * define props
     */
    let { table, row, index, rowLabel }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const label = $derived(rowLabel?.(row) ?? '');
</script>

<DropdownMenuLabel class="data-table-menu-heading">
    <span class="data-table-menu-heading-number">{t('table.rowHeading', { number: table.formatNumber((table.meta.from ?? 1) + index) })}</span>
    {#if label}
        <span class="data-table-menu-heading-dash">—</span>
        <span class="data-table-menu-heading-label" title={label}>{label}</span>
    {/if}
</DropdownMenuLabel>
<DropdownMenuSeparator />
