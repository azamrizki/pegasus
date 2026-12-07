<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLTableSectionElement> {
        ref?: HTMLTableSectionElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<tbody bind:this={ref} data-slot="table-body" class={['ui-table-body', className]} {...rest}>
    {@render children?.()}
</tbody>
