<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLLiAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLLiAttributes {
        ref?: HTMLLIElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), children, ...rest }: Props = $props();
</script>

<li bind:this={ref} data-slot="pagination-item" {...rest}>
    {@render children?.()}
</li>
