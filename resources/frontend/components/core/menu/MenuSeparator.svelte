<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), ...rest }: Props = $props();
</script>

<div bind:this={ref} role="separator" aria-orientation="horizontal" {...rest}></div>
