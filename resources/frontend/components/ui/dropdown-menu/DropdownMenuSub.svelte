<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { MenuSub } from '@/frontend/components/core/menu';

    /**
     * define types
     */
    interface Props {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { defaultOpen = false, open = $bindable(defaultOpen), onOpenChange, children }: Props = $props();

    /**
     * controllable open state, like Radix's useControllableState
     */
    function setOpen(next: boolean) {
        if (next === open) return;
        open = next;
        onOpenChange?.(next);
    }
</script>

<MenuSub {open} onOpenChange={setOpen}>
    {@render children?.()}
</MenuSub>
