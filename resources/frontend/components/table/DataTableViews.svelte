<!--
@component
DataTableViews — "Saved views", in the table card's head: named combinations of search, sort and applied filters, kept
in this browser. The button names the view on screen when it matches one. Click a view to open it, the trash button
forgets it, and the form at the bottom (a TextElement and a ButtonElement in a FieldScope) saves the current one.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { SavedView, Table } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';

    import { ButtonElement, FieldScope, TextElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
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
    const draft = $state({ name: '' });
    let open = $state(false);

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
        const trimmed = draft.name.trim();
        if (!trimmed) return;
        table.saveView(trimmed);
        toast.success(t('table.viewSaved', { name: trimmed }));
        draft.name = '';
    }
</script>

<Popover bind:open>
    <PopoverTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="outline" size="sm" class="data-table-views-trigger" aria-label={t('table.savedViews')} title={t('table.savedViews')}>
                <Icon name="bookmark" />
                {#if table.activeView}
                    <span class="data-table-button-label">{t('table.view')}</span>
                    <span class="data-table-views-name">{table.activeView.name}</span>
                {:else}
                    <span class="data-table-button-label">{t('table.savedViews')}</span>
                    {#if table.views.length}
                        <span class="data-table-count">{table.views.length}</span>
                    {/if}
                {/if}
                <Icon name="chevron-down" class="data-table-chevron" />
            </Button>
        {/snippet}
    </PopoverTrigger>
    <PopoverContent align="end" class="data-table-views">
        <div class="data-table-views-title">{t('table.savedViews')}</div>
        {#if table.views.length}
            <ul class="data-table-views-list">
                {#each table.views as view (view.id)}
                    <li>
                        <button type="button" class="data-table-views-item" data-active={table.activeView?.id === view.id || undefined} onclick={() => apply(view)}>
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
            <FieldScope value={draft} layout="stack" id="{id}-view" class="data-table-scope">
                <TextElement name="name" class="data-table-grow" placeholder={t('table.viewName')} ariaLabel={t('table.viewName')} maxlength={60} autocomplete="off" />
                <ButtonElement submit size="sm" icon="plus" label={t('table.saveView')} disabled={!draft.name.trim()} />
            </FieldScope>
        </form>
    </PopoverContent>
</Popover>
