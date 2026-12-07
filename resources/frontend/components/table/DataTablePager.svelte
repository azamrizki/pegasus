<!--
@component
DataTablePager — first / previous / "Page [n] of N" / next / last. The page box takes a number and opens it on
Enter or when it loses focus. `compact` drops the first and last buttons (mobile).
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        compact?: boolean;
    }

    /**
     * define props
     */
    let { table, compact = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const id = $props.id();
    const current = $derived(table.meta.current_page);
    const pages = $derived(Math.max(1, table.meta.last_page));

    /**
     * open the typed page, or put the current one back when the box holds no number
     */
    function commit(input: HTMLInputElement) {
        const page = Number(input.value);
        if (Number.isFinite(page) && page >= 1) table.goTo(page);
        input.value = String(table.page);
    }

    /**
     * Enter opens the typed page
     */
    function onKeydown(event: KeyboardEvent & { currentTarget: HTMLInputElement }) {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        commit(event.currentTarget);
    }
</script>

<div class="data-table-pager">
    {#if !compact}
        <Button variant="outline" size="icon-sm" disabled={current <= 1} onclick={() => table.goTo(1)} aria-label={t('table.firstPage')}>
            <Icon name="tabler:chevrons-left" />
        </Button>
    {/if}
    <Button variant="outline" size="icon-sm" disabled={current <= 1} onclick={() => table.goTo(current - 1)} aria-label={t('table.previousPage')}>
        <Icon name="chevron-left" />
    </Button>
    <label class="data-table-page-input" for="{id}-page">
        <span>{t('table.pageLabel')}</span>
        <Input
            id="{id}-page"
            inputmode="numeric"
            autocomplete="off"
            value={String(current)}
            aria-label={t('table.pageInput')}
            onkeydown={onKeydown}
            onblur={(event) => commit(event.currentTarget)}
        />
        <span>{t('table.pageOf', { pages: table.formatNumber(pages) })}</span>
    </label>
    <Button variant="outline" size="icon-sm" disabled={current >= pages} onclick={() => table.goTo(current + 1)} aria-label={t('table.nextPage')}>
        <Icon name="chevron-right" />
    </Button>
    {#if !compact}
        <Button variant="outline" size="icon-sm" disabled={current >= pages} onclick={() => table.goTo(pages)} aria-label={t('table.lastPage')}>
            <Icon name="tabler:chevrons-right" />
        </Button>
    {/if}
</div>
