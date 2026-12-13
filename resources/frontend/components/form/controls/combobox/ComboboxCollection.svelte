<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { getComboboxContext, getComboboxGroupContext, hasComboboxGroupContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.Collection: renders `children` for each filtered item of the enclosing
     * ComboboxGroup (its `items`), or of the root. Renders no element.
     */
    interface Props {
        children: Snippet<[item: unknown, index: number]>;
    }

    /**
     * define props
     */
    let { children }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();
    const group = hasComboboxGroupContext() ? getComboboxGroupContext() : null;

    /**
     * define variable
     */
    const items = $derived(group?.items ?? combobox.filteredItems);
</script>

{#each items as item, index (item)}
    {@render children(item, index)}
{/each}
