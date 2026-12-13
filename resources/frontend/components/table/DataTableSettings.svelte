<!--
@component
DataTableSettings — the ⚙ menu at the left of the toolbar: a checkbox per hideable column and a way back to the
default set (remembered in the browser), then two submenus that show their current value: the rows per page (back to
the first page) and the auto refresh interval (remembered too). On a phone that shows the desktop table, a last item
switches back to the cards.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table, TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { REFRESH_OPTIONS } from '@/frontend/composables/useTable.svelte';

    import { Button } from '@/frontend/components/ui/button';
    import {
        DropdownMenu,
        DropdownMenuCheckboxItem,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuRadioGroup,
        DropdownMenuRadioItem,
        DropdownMenuSeparator,
        DropdownMenuSub,
        DropdownMenuSubContent,
        DropdownMenuSubTrigger,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        columns: TableColumn<TRow>[];
        /** on a phone: back to the cards, as the last item */
        oncardview?: () => void;
    }

    /**
     * define props
     */
    let { table, columns, oncardview }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const hideable = $derived(columns.filter((column) => column.hideable !== false));

    /**
     * the menu label of an interval
     */
    function intervalLabel(seconds: number): string {
        if (!seconds) return t('table.refreshOff');
        if (seconds % 60 === 0) return t('table.refreshMinutes', { count: seconds / 60 });
        return t('table.refreshSeconds', { count: seconds });
    }
</script>

<DropdownMenu>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="outline" size="icon-sm" class="data-table-settings" aria-label={t('table.settings')} title={t('table.settings')}>
                <Icon name="settings" />
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="start" class="data-table-menu">
        {#if hideable.length}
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
            <DropdownMenuItem onSelect={table.resetColumns}>
                <Icon name="rotate-ccw" />
                {t('table.columnsReset')}
            </DropdownMenuItem>
            <DropdownMenuSeparator />
        {/if}
        <DropdownMenuSub>
            <DropdownMenuSubTrigger>
                <Icon name="tabler:list-numbers" />
                {t('table.perPage')}
                <span class="data-table-menu-value">{table.formatNumber(table.perPage)}</span>
            </DropdownMenuSubTrigger>
            <DropdownMenuSubContent class="data-table-menu">
                <DropdownMenuRadioGroup value={String(table.perPage)} onValueChange={(value: string) => table.setPerPage(Number(value))}>
                    {#each table.perPageOptions as size (size)}
                        <DropdownMenuRadioItem value={String(size)}>{table.formatNumber(size)}</DropdownMenuRadioItem>
                    {/each}
                </DropdownMenuRadioGroup>
            </DropdownMenuSubContent>
        </DropdownMenuSub>
        <DropdownMenuSub>
            <DropdownMenuSubTrigger>
                <Icon name="tabler:clock" />
                {t('table.autoRefresh')}
                <span class="data-table-menu-value">{intervalLabel(table.refresh)}</span>
            </DropdownMenuSubTrigger>
            <DropdownMenuSubContent class="data-table-menu">
                <DropdownMenuRadioGroup value={String(table.refresh)} onValueChange={(value: string) => table.setRefresh(Number(value))}>
                    {#each REFRESH_OPTIONS as seconds (seconds)}
                        <DropdownMenuRadioItem value={String(seconds)}>{intervalLabel(seconds)}</DropdownMenuRadioItem>
                    {/each}
                </DropdownMenuRadioGroup>
            </DropdownMenuSubContent>
        </DropdownMenuSub>
        {#if oncardview}
            <DropdownMenuSeparator />
            <DropdownMenuItem onSelect={oncardview}>
                <Icon name="tabler:layout-cards" />
                {t('table.cardView')}
            </DropdownMenuItem>
        {/if}
    </DropdownMenuContent>
</DropdownMenu>
