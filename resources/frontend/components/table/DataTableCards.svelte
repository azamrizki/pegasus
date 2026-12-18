<!--
@component
DataTableCards — the rows as cards on mobile. The head holds the checkbox (selectable tables), the first column as the
title, the `card: 'head'` columns (a status badge) and the ⋯ menu; the other columns follow one per row, label on the
left and value on the right, with a line between rows. A `card` snippet replaces that list.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Table, TableCellContext, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import DataTableCheckbox from './DataTableCheckbox.svelte';
    import DataTableLock from './DataTableLock.svelte';
    import DataTableRowMenu from './DataTableRowMenu.svelte';
    import DataTableValue from './DataTableValue.svelte';
    import { Skeleton } from '@/frontend/components/ui/skeleton';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        columns: TableColumn<TRow>[];
        selectable?: boolean;
        skeleton?: boolean;
        menu?: Snippet<[TableCellContext<TRow>]>;
        rowLabel?: (row: TRow) => string | null | undefined;
        actions?: Snippet<[TableCellContext<TRow>]>;
        card?: Snippet<[TableCellContext<TRow>]>;
    }

    /**
     * define props
     */
    let { table, columns, selectable = false, skeleton = false, menu, rowLabel, actions, card }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const shown = $derived(columns.filter((column) => !column.hideOnMobile));
    const title = $derived(shown[0]);
    const heads = $derived(shown.slice(1).filter((column) => column.card === 'head'));
    const rest = $derived(shown.slice(1).filter((column) => column.card !== 'head'));
</script>

<div class="data-table-cards" data-loading={table.loading && table.loaded}>
    {#if skeleton}
        <div class="data-table-cards-skeleton">
            {#each [0, 1, 2, 3] as row (row)}
                <div class="data-table-item">
                    <div class="data-table-item-head"><Skeleton class="data-table-skeleton" /></div>
                    <div class="data-table-item-fields">
                        {#each [0, 1] as line (line)}
                            <div class="data-table-item-field">
                                <Skeleton class="data-table-skeleton" />
                                <Skeleton class="data-table-skeleton" />
                            </div>
                        {/each}
                    </div>
                </div>
            {/each}
        </div>
    {:else}
        <div class="data-table-cards-list">
            {#each table.rows as row, index (table.keyOf(row))}
                {@const context = { row, value: undefined, index }}
                <div class="data-table-item" data-state={table.isSelected(row) ? 'selected' : undefined}>
                    <div class="data-table-item-head">
                        {#if selectable && table.canSelect(row)}
                            <DataTableCheckbox class="data-table-item-select" checked={table.isSelected(row)} label={t('table.selectRow')} onchange={(checked) => table.toggle(row, checked)} />
                        {:else if selectable}
                            <DataTableLock class="data-table-item-select" label={table.selectHintOf(row)} />
                        {/if}
                        {#if title}
                            <div class="data-table-item-title">
                                <DataTableValue column={title} {row} {index} />
                            </div>
                        {/if}
                        {#each heads as column (column.key)}
                            <div class={['data-table-item-badge', column.class]}><DataTableValue {column} {row} {index} /></div>
                        {/each}
                        {#if menu}
                            <div class="data-table-item-menu"><DataTableRowMenu {table} {context} {menu} {rowLabel} /></div>
                        {:else if actions}
                            <div class="data-table-item-actions">{@render actions(context)}</div>
                        {/if}
                    </div>
                    {#if card}
                        <div class="data-table-item-body">{@render card(context)}</div>
                    {:else if rest.length}
                        <dl class="data-table-item-fields">
                            {#each rest as column (column.key)}
                                <div class="data-table-item-field">
                                    <dt>{t(column.label)}</dt>
                                    <dd class={column.class} data-muted={column.muted || undefined}><DataTableValue {column} {row} {index} /></dd>
                                </div>
                            {/each}
                        </dl>
                    {/if}
                </div>
            {/each}
        </div>
    {/if}
</div>
