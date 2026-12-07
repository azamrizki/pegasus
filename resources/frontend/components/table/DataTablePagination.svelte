<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Label } from '@/frontend/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';

    /**
     * define types
     */
    interface Props {
        table: Table<TRow>;
        selectable?: boolean;
    }

    /**
     * define props
     */
    let { table, selectable = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const id = $props.id();
    const meta = $derived(table.meta);
    const pages = $derived(Math.max(1, meta.last_page));
</script>

<div class="data-table-pagination">
    <div class="data-table-summary">
        {#if selectable && table.selection.size}
            {t('table.selected', { count: table.selection.size, total: table.rows.length })}
        {:else if meta.total}
            {t('table.range', { from: meta.from ?? 0, to: meta.to ?? 0, total: meta.total })}
        {/if}
    </div>
    <div class="data-table-pager">
        <div class="data-table-per-page">
            <Label for="{id}-per-page">{t('table.perPage')}</Label>
            <Select value={String(table.perPage)} onValueChange={(value) => table.setPerPage(Number(value))}>
                <SelectTrigger size="sm" class="data-table-per-page-trigger" id="{id}-per-page">
                    <SelectValue placeholder={String(table.perPage)} />
                </SelectTrigger>
                <SelectContent side="top">
                    {#each table.perPageOptions as size (size)}
                        <SelectItem value={String(size)}>{size}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>
        <div class="data-table-page">{t('table.page', { page: meta.current_page, pages })}</div>
        <div class="data-table-nav">
            <Button variant="outline" size="icon" class="data-table-nav-edge" disabled={meta.current_page <= 1} onclick={() => table.goTo(1)}>
                <span class="sr-only">{t('table.firstPage')}</span>
                <Icon name="tabler:chevrons-left" />
            </Button>
            <Button variant="outline" size="icon" class="size-8" disabled={meta.current_page <= 1} onclick={() => table.goTo(meta.current_page - 1)}>
                <span class="sr-only">{t('table.previousPage')}</span>
                <Icon name="tabler:chevron-left" />
            </Button>
            <Button variant="outline" size="icon" class="size-8" disabled={meta.current_page >= pages} onclick={() => table.goTo(meta.current_page + 1)}>
                <span class="sr-only">{t('table.nextPage')}</span>
                <Icon name="tabler:chevron-right" />
            </Button>
            <Button variant="outline" size="icon" class="data-table-nav-edge" disabled={meta.current_page >= pages} onclick={() => table.goTo(pages)}>
                <span class="sr-only">{t('table.lastPage')}</span>
                <Icon name="tabler:chevrons-right" />
            </Button>
        </div>
    </div>
</div>
