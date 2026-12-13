<!--
@component
DataTableCards — the rows as cards on mobile. The first column is the card's title, the others follow as label /
value lines; a `card` snippet replaces that body. The checkbox (selectable tables) and the ⋯ menu sit in the
card's corners.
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
        actions?: Snippet<[TableCellContext<TRow>]>;
        card?: Snippet<[TableCellContext<TRow>]>;
    }

    /**
     * define props
     */
    let { table, columns, selectable = false, skeleton = false, menu, actions, card }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const shown = $derived(columns.filter((column) => !column.hideOnMobile));
    const title = $derived(shown[0]);
    const rest = $derived(shown.slice(1));
</script>

<div class="data-table-cards" data-loading={table.loading && table.loaded}>
    {#if skeleton}
        <div class="data-table-cards-skeleton">
            {#each [0, 1, 2, 3] as row (row)}
                <div class="data-table-item">
                    <div class="data-table-item-body">
                        <Skeleton class="data-table-skeleton" />
                        <Skeleton class="data-table-skeleton" />
                        <Skeleton class="data-table-skeleton" />
                    </div>
                </div>
            {/each}
        </div>
    {:else}
        <div class="data-table-cards-list">
            {#each table.rows as row, index (table.keyOf(row))}
                {@const context = { row, value: undefined, index }}
                <div class="data-table-item" data-state={table.isSelected(row) ? 'selected' : undefined}>
                    {#if selectable && table.canSelect(row)}
                        <DataTableCheckbox class="data-table-item-select" checked={table.isSelected(row)} label={t('table.selectRow')} onchange={(checked) => table.toggle(row, checked)} />
                    {:else if selectable}
                        <DataTableLock class="data-table-item-select" label={table.selectHintOf(row)} />
                    {/if}
                    <div class="data-table-item-body">
                        {#if card}
                            {@render card(context)}
                        {:else if title}
                            <div class="data-table-item-title">
                                <DataTableValue column={title} {row} {index} />
                            </div>
                            {#if rest.length}
                                <dl class="data-table-item-fields">
                                    {#each rest as column (column.key)}
                                        <div class="data-table-item-field">
                                            <dt>{t(column.label)}</dt>
                                            <dd class={column.class} data-muted={column.muted || undefined}><DataTableValue {column} {row} {index} /></dd>
                                        </div>
                                    {/each}
                                </dl>
                            {/if}
                        {/if}
                    </div>
                    {#if menu}
                        <div class="data-table-item-menu"><DataTableRowMenu {context} {menu} /></div>
                    {:else if actions}
                        <div class="data-table-item-actions">{@render actions(context)}</div>
                    {/if}
                </div>
            {/each}
        </div>
    {/if}
</div>
