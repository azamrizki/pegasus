<!--
@component
DataTableRowMenu — the ⋯ button of a row and its menu: the row's heading (DataTableMenuHeading), then the page's
DropdownMenu items.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Table, TableCellContext } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import DataTableMenuHeading from './DataTableMenuHeading.svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        context: TableCellContext<TRow>;
        menu: Snippet<[TableCellContext<TRow>]>;
        rowLabel?: (row: TRow) => string | null | undefined;
    }

    /**
     * define props
     */
    let { table, context, menu, rowLabel }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<DropdownMenu>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="ghost" size="icon-sm" class="data-table-kebab" aria-label={t('table.rowActions')}>
                <Icon name="ellipsis" />
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end" class="data-table-menu">
        <DataTableMenuHeading {table} row={context.row} index={context.index} {rowLabel} />
        {@render menu(context)}
    </DropdownMenuContent>
</DropdownMenu>
