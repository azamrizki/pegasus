<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    /**
     * define types
     */
    interface Props {
        children?: Snippet;
    }

    /**
     * define props
     */
    let { children }: Props = $props();
</script>

{@render children?.()}
