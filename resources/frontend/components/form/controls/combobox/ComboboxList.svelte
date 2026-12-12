<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getComboboxContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.List (role="listbox"). With the root's `items`, `children` is called once per
     * filtered item (or group) with the item and its index, like base-ui's function child; without
     * `items` it renders the children as they are.
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'children'> {
        ref?: HTMLDivElement | null;
        children?: Snippet<[item: unknown, index: number]>;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, onkeydown, ...rest }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();

    /**
     * register as the combobox list
     */
    function track(node: HTMLDivElement) {
        combobox.listElement = node;
        return () => {
            if (combobox.listElement === node) combobox.listElement = null;
        };
    }

    /**
     * Enter on the list picks the highlighted item
     */
    function handleKeyDown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented || combobox.disabled || combobox.readOnly) return;
        if (event.key === 'Enter' && combobox.highlightedIndex !== null) {
            event.preventDefault();
            event.stopPropagation();
            combobox.items[combobox.highlightedIndex]?.node.click();
        }
    }
</script>

<div
    bind:this={ref}
    id={combobox.listId}
    role="listbox"
    tabindex="-1"
    aria-multiselectable={combobox.multiple ? 'true' : undefined}
    aria-readonly={combobox.readOnly || undefined}
    data-slot="combobox-list"
    data-empty={combobox.listEmpty ? '' : undefined}
    class={['ui-combobox-list', className]}
    {...rest}
    onkeydown={handleKeyDown}
    {@attach track}
>
    {#if combobox.hasItems}
        {#each combobox.filteredItems as item, index (item)}
            {@render children?.(item, index)}
        {/each}
    {:else}
        {@render children?.(undefined, -1)}
    {/if}
</div>
