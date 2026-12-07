<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLTableRowElement> {
        ref?: HTMLTableRowElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<tr bind:this={ref} data-slot="table-row" class={['ui-table-row', className]} {...rest}>
    {@render children?.()}
</tr>
