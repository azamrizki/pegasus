<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLOlAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLOlAttributes {
        ref?: HTMLOListElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<ol bind:this={ref} data-slot="breadcrumb-list" class={['ui-breadcrumb-list', className]} {...rest}>
    {@render children?.()}
</ol>
