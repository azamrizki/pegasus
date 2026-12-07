<!--
@component
DataTableViews — "Saved views": named combinations of search, sort and applied filters, kept in this browser.
Click a view to open it, the trash button forgets it, and the form at the bottom saves the current one.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { SavedView, Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';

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
    const toast = useToast();

    /**
     * define variable
     */
    const id = $props.id();
    let open = $state(false);
    let name = $state('');

    /**
     * open a view and close the popover
     */
    function apply(view: SavedView) {
        table.applyView(view);
        open = false;
    }

    /**
     * save the current view under the typed name
     */
    function save(event: SubmitEvent) {
        event.preventDefault();
        const trimmed = name.trim();
        if (!trimmed) return;
        table.saveView(trimmed);
        toast.success(t('table.viewSaved', { name: trimmed }));
        name = '';
    }
</script>

<Popover bind:open>
    <PopoverTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="ghost" size="sm">
                <Icon name="bookmark" />
                <span class="data-table-button-label">{t('table.savedViews')}</span>
                {#if table.views.length}
                    <span class="data-table-count">{table.views.length}</span>
                {/if}
            </Button>
        {/snippet}
    </PopoverTrigger>
    <PopoverContent align="end" class="data-table-views">
        <div class="data-table-views-title">{t('table.savedViews')}</div>
        {#if table.views.length}
            <ul class="data-table-views-list">
                {#each table.views as view (view.id)}
                    <li>
                        <button type="button" class="data-table-views-item" onclick={() => apply(view)}>
                            <Icon name="bookmark" />
                            <span>{view.name}</span>
                        </button>
                        <Button variant="ghost" size="icon-xs" aria-label={t('table.deleteView', { name: view.name })} onclick={() => table.deleteView(view.id)}>
                            <Icon name="trash-2" />
                        </Button>
                    </li>
                {/each}
            </ul>
        {:else}
            <p class="data-table-views-empty">{t('table.noViews')}</p>
        {/if}
        <form class="data-table-views-form" onsubmit={save}>
            <Input id="{id}-name" bind:value={name} placeholder={t('table.viewName')} aria-label={t('table.viewName')} maxlength={60} />
            <Button type="submit" size="sm" disabled={!name.trim()}>
                <Icon name="plus" />
                {t('table.saveView')}
            </Button>
        </form>
    </PopoverContent>
</Popover>
