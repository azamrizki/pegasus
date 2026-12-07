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
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<li bind:this={ref} data-slot="breadcrumb-item" class={['ui-breadcrumb-item', className]} {...rest}>
    {@render children?.()}
</li>
