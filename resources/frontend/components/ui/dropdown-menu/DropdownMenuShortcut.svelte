<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLSpanElement> {
        ref?: HTMLSpanElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<span bind:this={ref} data-slot="dropdown-menu-shortcut" class={['ui-dropdown-menu-shortcut', className]} {...rest}>
    {@render children?.()}
</span>
