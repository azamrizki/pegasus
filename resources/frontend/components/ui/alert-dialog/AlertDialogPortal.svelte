<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { DialogPortal } from '@/frontend/components/ui/dialog';

    /**
     * define types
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

<DialogPortal {to}>
    {@render children?.()}
</DialogPortal>
