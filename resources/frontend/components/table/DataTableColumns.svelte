<!--
@component
DataTableColumns — the "Columns" menu: a checkbox per hideable column, remembered in the browser, and a way back
to the default set.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import {
        DropdownMenu,
        DropdownMenuCheckboxItem,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        columns: TableColumn<TRow>[];
    }

    /**
     * define props
     */
    let { table, columns }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const hideable = $derived(columns.filter((column) => column.hideable !== false));
</script>

<DropdownMenu>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="outline" size="sm" aria-label={t('table.columns')}>
                <Icon name="tabler:layout-columns" />
                <span class="data-table-button-label">{t('table.columns')}</span>
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end" class="data-table-menu">
        <DropdownMenuLabel>{t('table.columns')}</DropdownMenuLabel>
        {#each hideable as column (column.key)}
            <DropdownMenuCheckboxItem
                checked={table.isVisible(column)}
                onCheckedChange={(checked: boolean) => table.setVisible(column.key, checked)}
                onSelect={(event: Event) => event.preventDefault()}
            >
                {t(column.label)}
            </DropdownMenuCheckboxItem>
        {/each}
        <DropdownMenuSeparator />
        <DropdownMenuItem onSelect={table.resetColumns}>
            <Icon name="rotate-ccw" />
            {t('table.columnsReset')}
        </DropdownMenuItem>
    </DropdownMenuContent>
</DropdownMenu>
