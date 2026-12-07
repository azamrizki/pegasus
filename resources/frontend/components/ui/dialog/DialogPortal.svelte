<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import Portal from '@/frontend/components/core/Portal.svelte';

    /**
     * define types
     *
     * The overlay and content inside handle their own presence, so the portal can stay mounted.
     */
    interface Props {
        to?: HTMLElement | string;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { to, children }: Props = $props();
</script>

<Portal {to}>
    {@render children?.()}
</Portal>
