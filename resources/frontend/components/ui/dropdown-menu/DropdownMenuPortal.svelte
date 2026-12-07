<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    /**
     * define types
     *
     * Kept for API parity with shadcn. DropdownMenuContent and DropdownMenuSubContent always render in a portal
     * (the shared Popper positions against the viewport), so this part only renders its children.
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
