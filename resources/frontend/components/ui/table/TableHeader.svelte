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

<thead bind:this={ref} data-slot="table-header" class={['ui-table-header', className]} {...rest}>
    {@render children?.()}
</thead>
