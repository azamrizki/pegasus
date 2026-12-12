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
     * base-ui's Combobox.Empty: a polite live region that shows its children only when the filtered `items`
     * are empty. shadcn hides it with CSS unless the popup has data-empty.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();
</script>

<div bind:this={ref} role="status" aria-live="polite" aria-atomic="true" data-slot="combobox-empty" class={['ui-combobox-empty', className]} {...rest}>
    {#if combobox.listEmpty}
        {@render children?.()}
    {/if}
</div>
