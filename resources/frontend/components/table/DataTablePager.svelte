<!--
@component
DataTablePager — first / previous / "Page [n] of N" / next / last. The page box (a TextElement in a FieldScope) takes a
number and opens it on Enter or when it loses focus. `compact` drops the first and last buttons (mobile).
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';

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
     *
     * `typed` is the text while the page box is edited; the box shows the current page otherwise. `box` is the
     * FieldScope value over it.
     */
    const id = $props.id();
    const current = $derived(table.meta.current_page);
    const pages = $derived(Math.max(1, table.meta.last_page));
    let typed = $state<string | null>(null);
    const box: Record<string, unknown> = {
        get page(): string {
            return typed ?? String(current);
        },
        set page(value: unknown) {
            typed = typeof value === 'string' ? value : '';
        },
    };

    /**
     * open the typed page (Enter or leaving the box), or show the current one again when the box holds no number
     */
    function commit(event: Event) {
        event.preventDefault();
        if (typed === null) return;
        const page = Number(typed);
        typed = null;
        if (Number.isFinite(page) && page >= 1) table.goTo(page);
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
    <form class="data-table-page-input" onsubmit={commit} onfocusout={commit}>
        <span>{t('table.pageLabel')}</span>
        <FieldScope value={box} layout="stack" id="{id}-pager" class="data-table-scope">
            <TextElement name="page" inputmode="numeric" autocomplete="off" ariaLabel={t('table.pageInput')} />
        </FieldScope>
        <span>{t('table.pageOf', { pages: table.formatNumber(pages) })}</span>
    </form>
    <Button variant="outline" size="icon-sm" disabled={current >= pages} onclick={() => table.goTo(current + 1)} aria-label={t('table.nextPage')}>
        <Icon name="chevron-right" />
    </Button>
    {#if !compact}
        <Button variant="outline" size="icon-sm" disabled={current >= pages} onclick={() => table.goTo(pages)} aria-label={t('table.lastPage')}>
            <Icon name="tabler:chevrons-right" />
        </Button>
    {/if}
</div>
