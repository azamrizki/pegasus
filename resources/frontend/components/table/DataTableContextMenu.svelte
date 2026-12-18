<!--
@component
DataTableContextMenu — the menu a right click on a row opens at the pointer: the row's heading, the page's ⋯ menu items
for that row, then
the table's own (select the row, copy the clicked cell, copy the row). A right click on a link, a field or selected text,
or with Shift held, keeps the browser's menu. DataTable calls `open(event)` from the rows' `contextmenu` event.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Table, TableCellContext, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { cellText } from '@/frontend/composables/useTable.svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import DataTableMenuHeading from './DataTableMenuHeading.svelte';
    import DataTableMenuAnchor from './DataTableMenuAnchor.svelte';
    import { ContextMenu, ContextMenuContent } from '@/frontend/components/ui/context-menu';
    import { DropdownMenuItem, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Target {
        row: TRow;
        index: number;
        column: TableColumn<TRow> | null;
    }

    interface Props {
        table: Table<TRow>;
        columns: TableColumn<TRow>[];
        selectable?: boolean;
        menu?: Snippet<[TableCellContext<TRow>]>;
        rowLabel?: (row: TRow) => string | null | undefined;
        /** the index of the row the menu is open for, for its highlight */
        active?: number | null;
        oncopyrow: (row: TRow) => void;
        oncopyvalue: (text: string) => void;
    }

    /**
     * define props
     */
    let { table, columns, selectable = false, menu, rowLabel, active = $bindable(null), oncopyrow, oncopyvalue }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    let shown = $state(false);
    let target = $state<Target | null>(null);
    let anchor = $state<DataTableMenuAnchor | null>(null);

    const value = $derived(target?.column ? cellText(target.column, target.row).trim() : '');
    const short = $derived(value.length > 28 ? `${value.slice(0, 27)}…` : value);

    /**
     * open the menu for the row under a right click, unless the browser's own menu is the better one there
     */
    export function open(event: MouseEvent) {
        const element = event.target as Element | null;
        if (event.shiftKey || !element) return;
        if (element.closest('a[href], input, textarea, select, [contenteditable=""], [contenteditable="true"]')) return;
        const selection = window.getSelection();
        if (selection && !selection.isCollapsed && selection.containsNode(element, true)) return;
        const tr = element.closest<HTMLElement>('tr[data-index]');
        const index = Number(tr?.dataset.index);
        const row = table.rows[index];
        if (!tr || row === undefined) return;
        const key = element.closest<HTMLElement>('td[data-column]')?.dataset.column;
        event.preventDefault();
        target = { row, index, column: columns.find((column) => column.key === key) ?? null };
        // the menu key and Shift+F10 fire at (0, 0): open under the focused element instead
        const box = event.clientX || event.clientY ? null : element.getBoundingClientRect();
        anchor?.at(box ? box.left : event.clientX, box ? box.bottom : event.clientY);
        shown = true;
        active = index;
    }

    /**
     * follow the menu closing (an item, Escape, a click outside)
     */
    function onOpenChange(next: boolean) {
        if (!next) active = null;
    }
</script>

<ContextMenu bind:open={shown} {onOpenChange}>
    <DataTableMenuAnchor bind:this={anchor} />
    {#if target}
        {@const { row, index } = target}
        <ContextMenuContent class="data-table-menu">
            <DataTableMenuHeading {table} {row} {index} {rowLabel} />
            {#if menu}
                {@render menu({ row, value: undefined, index })}
                <DropdownMenuSeparator />
            {/if}
            {#if selectable && table.canSelect(row)}
                {#if table.isSelected(row)}
                    <DropdownMenuItem onSelect={() => table.toggle(row, false)}>
                        <Icon name="x" />
                        {t('table.deselectRow')}
                    </DropdownMenuItem>
                {:else}
                    <DropdownMenuItem onSelect={() => table.toggle(row, true)}>
                        <Icon name="circle-check" />
                        {t('table.selectRow')}
                    </DropdownMenuItem>
                {/if}
            {/if}
            {#if value}
                <DropdownMenuItem onSelect={() => oncopyvalue(value)}>
                    <Icon name="copy" />
                    {t('table.copyCell', { value: short })}
                </DropdownMenuItem>
            {/if}
            <DropdownMenuItem onSelect={() => oncopyrow(row)}>
                <Icon name="tabler:clipboard-list" />
                {t('table.copyRow')}
            </DropdownMenuItem>
        </ContextMenuContent>
    {/if}
</ContextMenu>
