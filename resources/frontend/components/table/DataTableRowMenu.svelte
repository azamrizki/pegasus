<!--
@component
DataTableRowMenu — the ⋯ button of a row and its menu; the page fills the menu with DropdownMenu items.
-->
<script lang="ts" generics="TRow">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { TableCellContext } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        context: TableCellContext<TRow>;
        menu: Snippet<[TableCellContext<TRow>]>;
    }

    /**
     * define props
     */
    let { context, menu }: Props = $props();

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
        {@render menu(context)}
    </DropdownMenuContent>
</DropdownMenu>
