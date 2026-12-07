<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLElement> {
        ref?: HTMLElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<nav bind:this={ref} aria-label="pagination" data-slot="pagination" class={['ui-pagination', className]} {...rest}>
    {@render children?.()}
</nav>
