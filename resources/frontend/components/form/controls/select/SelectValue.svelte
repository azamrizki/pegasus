<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getSelectContext } from '@/frontend/lib/form/controls/select/context';
    import { shouldShowPlaceholder } from '@/frontend/lib/form/controls/select/typeahead';

    /**
     * define types
     *
     * Radix ignores `class` and `style` here: the value isn't meant to be styled. Without `children` it
     * shows the text of the selected item (Radix portals the item text into this span).
     */
    interface Props extends Omit<HTMLAttributes<HTMLSpanElement>, 'placeholder' | 'class' | 'style'> {
        placeholder?: string | Snippet;
        ref?: HTMLSpanElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { placeholder = '', ref = $bindable(null), children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const select = getSelectContext();

    /**
     * define variable
     */
    const showPlaceholder = $derived(shouldShowPlaceholder(select.value));
    const selectedText = $derived(select.items.find((item) => item.value === select.value)?.text);

    /**
     * register as the value node: item-aligned positioning lines the selected item text up with it
     */
    function track(node: HTMLElement) {
        select.valueNode = node;
        return () => {
            if (select.valueNode === node) select.valueNode = null;
        };
    }
</script>

<span bind:this={ref} data-slot="select-value" {...rest} style="pointer-events: none;" {@attach track}>
    {#if showPlaceholder}
        {#if typeof placeholder === 'string'}{placeholder}{:else}{@render placeholder()}{/if}
    {:else if children}
        {@render children()}
    {:else}
        {@render selectedText?.()}
    {/if}
</span>
