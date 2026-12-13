<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { onDestroy } from 'svelte';
    import { usePopper } from '@/frontend/lib/core/composables/usePopper.svelte';

    import { setHoverCardContext } from '@/frontend/lib/ui/hover-card/context';

    /**
     * define types
     *
     * Like Radix's HoverCard.Root, the root renders no element of its own.
     */
    interface Props {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        openDelay?: number;
        closeDelay?: number;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultOpen = false,
        open = $bindable(defaultOpen),
        onOpenChange,
        openDelay = 700,
        closeDelay = 300,
        children,
    }: Props = $props();

    /**
     * define initialization
     */
    const popper = usePopper();

    /**
     * define variable
     *
     * Timers and flags are plain values (refs in Radix): nothing renders from them.
     */
    let openTimer = 0;
    let closeTimer = 0;
    let hasSelection = false;
    let isPointerDownOnContent = false;

    onDestroy(() => {
        clearTimeout(openTimer);
        clearTimeout(closeTimer);
    });

    /**
     * define injection
     */
    setHoverCardContext({
        get open() {
            return open;
        },
        popper,
        onOpen: () => {
            clearTimeout(closeTimer);
            openTimer = window.setTimeout(() => setOpen(true), openDelay);
        },
        onClose: () => {
            clearTimeout(openTimer);
            if (!hasSelection && !isPointerDownOnContent)
                closeTimer = window.setTimeout(() => setOpen(false), closeDelay);
        },
        onDismiss: () => setOpen(false),
        get hasSelection() {
            return hasSelection;
        },
        set hasSelection(value) {
            hasSelection = value;
        },
        get isPointerDownOnContent() {
            return isPointerDownOnContent;
        },
        set isPointerDownOnContent(value) {
            isPointerDownOnContent = value;
        },
    });

    /**
     * change the open state and report it
     */
    function setOpen(next: boolean) {
        if (next === open) return;
        open = next;
        onOpenChange?.(next);
    }
</script>

{@render children?.()}
