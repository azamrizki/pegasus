<!--
@component
StatGrid — the row of StatCards above a data table: one swipeable row on mobile, 2 columns from md, 4 from xl.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        children?: Snippet;
    }

    /**
     * define props
     */
    let { class: className, children, ...rest }: Props = $props();
</script>

<div class={['stat-grid', className]} {...rest}>
    {@render children?.()}
</div>
