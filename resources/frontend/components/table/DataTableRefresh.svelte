<!--
@component
DataTableRefresh — reload now (also `mod+enter`: ⌘↵ / Ctrl+Enter). While auto refresh is on (set in the ⚙ menu), the
button counts down the seconds to the next reload with a thin bar; the clock waits while rows are selected or the tab
is hidden.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useShortcut } from '@/frontend/composables/useShortcut';

    import { Button } from '@/frontend/components/ui/button';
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
    const shortcut = useShortcut();

    /**
     * define variable
     */
    const progress = $derived(table.refresh ? Math.round((table.refreshLeft / table.refresh) * 100) : 0);
    const title = $derived(table.refresh ? t('table.refreshIn', { seconds: table.refreshLeft }) : t('table.reloadShortcut', { keys: shortcut.label('mod+enter') }));
</script>

<Button
    variant="outline"
    size={table.refresh ? 'sm' : 'icon-sm'}
    class="data-table-refresh"
    aria-busy={table.loading}
    onclick={table.reload}
    aria-label={t('table.reload')}
    {title}
>
    <Icon name="refresh-cw" class={[{ 'data-table-refresh-spin': table.loading && table.loaded }]} />
    {#if table.refresh}
        <span class="data-table-refresh-count">{table.refreshLeft}s</span>
        <span class="data-table-refresh-bar" style:--progress="{progress}%"></span>
    {/if}
</Button>
