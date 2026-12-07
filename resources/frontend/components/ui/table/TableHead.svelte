<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLThAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLThAttributes {
        ref?: HTMLTableCellElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<th bind:this={ref} data-slot="table-head" class={['ui-table-head', className]} {...rest}>
    {@render children?.()}
</th>
