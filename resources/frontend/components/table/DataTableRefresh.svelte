<!--
@component
DataTableRefresh — reload now, plus the auto refresh interval. While auto refresh is on, the button counts down
the seconds to the next reload with a thin bar; the clock waits while rows are selected or the tab is hidden.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { REFRESH_OPTIONS } from '@/frontend/composables/useTable.svelte';

    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuLabel,
        DropdownMenuRadioGroup,
        DropdownMenuRadioItem,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
    }

    /**
     * define props
     */
    let { table }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const progress = $derived(table.refresh ? Math.round((table.refreshLeft / table.refresh) * 100) : 0);

    /**
     * the menu label of an interval
     */
    function intervalLabel(seconds: number): string {
        if (!seconds) return t('table.refreshOff');
        if (seconds % 60 === 0) return t('table.refreshMinutes', { count: seconds / 60 });
        return t('table.refreshSeconds', { count: seconds });
    }
</script>

<ButtonGroup class="data-table-refresh">
    <Button
        variant="outline"
        size="sm"
        class="data-table-refresh-now"
        aria-busy={table.loading}
        onclick={table.reload}
        aria-label={t('table.reload')}
        title={table.refresh ? t('table.refreshIn', { seconds: table.refreshLeft }) : t('table.reload')}
    >
        <Icon name="refresh-cw" class={[{ 'data-table-refresh-spin': table.loading && table.loaded }]} />
        {#if table.refresh}
            <span class="data-table-refresh-count">{table.refreshLeft}s</span>
            <span class="data-table-refresh-bar" style:--progress="{progress}%"></span>
        {/if}
    </Button>
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button {...props} variant="outline" size="icon-sm" class="data-table-refresh-menu" aria-label={t('table.autoRefresh')}>
                    <Icon name="chevron-down" />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="data-table-menu">
            <DropdownMenuLabel>{t('table.autoRefresh')}</DropdownMenuLabel>
            <DropdownMenuRadioGroup value={String(table.refresh)} onValueChange={(value: string) => table.setRefresh(Number(value))}>
                {#each REFRESH_OPTIONS as seconds (seconds)}
                    <DropdownMenuRadioItem value={String(seconds)}>{intervalLabel(seconds)}</DropdownMenuRadioItem>
                {/each}
            </DropdownMenuRadioGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</ButtonGroup>
