<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLTdAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLTdAttributes {
        ref?: HTMLTableCellElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<td bind:this={ref} data-slot="table-cell" class={['ui-table-cell', className]} {...rest}>
    {@render children?.()}
</td>
