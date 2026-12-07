<!--
@component
DataTableValue — what one column shows for one row: its cell snippet, else the (formatted) value in the
DataTableCell shape, `—` when empty. Shared by the table and the mobile cards.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { TableColumn } from '@/frontend/composables/useTable.svelte';

    import { cellValue } from '@/frontend/composables/useTable.svelte';

    import DataTableCell from './DataTableCell.svelte';

    /**
     * define types
     */
    interface Props {
        column: TableColumn<TRow>;
        row: TRow;
        index: number;
    }

    /**
     * define props
     */
    let { column, row, index }: Props = $props();

    /**
     * define variable
     */
    const raw = $derived(cellValue(row, column.key));
    const text = $derived(raw === null || raw === undefined || raw === '' ? null : column.format ? column.format(raw, row) : String(raw));
    const sub = $derived(column.sub ? cellValue(row, column.sub) : null);
</script>

{#if column.cell}
    {@render column.cell({ row, value: raw, index })}
{:else if column.sub || column.copy}
    <DataTableCell value={text} sub={sub === null || sub === undefined ? null : String(sub)} copy={column.copy} strong={Boolean(column.sub)} />
{:else if text === null}
    <span class="data-table-blank">—</span>
{:else}
    {text}
{/if}
