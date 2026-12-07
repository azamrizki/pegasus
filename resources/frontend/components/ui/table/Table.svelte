<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLTableAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLTableAttributes {
        ref?: HTMLTableElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div data-slot="table-container" class="ui-table-container">
    <table bind:this={ref} data-slot="table" class={['ui-table', className]} {...rest}>
        {@render children?.()}
    </table>
</div>
