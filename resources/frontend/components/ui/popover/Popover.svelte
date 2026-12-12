<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { usePopper } from '@/frontend/lib/core/composables/usePopper.svelte';

    import { setPopoverContext } from '@/frontend/lib/ui/popover/context';

    /**
     * define types
     *
     * Like Radix's Popover.Root, the root renders no element of its own.
     */
    interface Props {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        modal?: boolean;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { defaultOpen = false, open = $bindable(defaultOpen), onOpenChange, modal = false, children }: Props = $props();

    /**
     * define initialization
     */
    const popper = usePopper();

    /**
     * define variable
     */
    const contentId = $props.id();
    let trigger = $state.raw<HTMLElement | null>(null);
    let hasCustomAnchor = $state(false);

    /**
     * define injection
     */
    setPopoverContext({
        get open() {
            return open;
        },
        get modal() {
            return modal;
        },
        contentId,
        popper,
        get trigger() {
            return trigger;
        },
        set trigger(node) {
            trigger = node;
        },
        get hasCustomAnchor() {
            return hasCustomAnchor;
        },
        set hasCustomAnchor(value) {
            hasCustomAnchor = value;
        },
        setOpen: (next) => {
            if (next === open) return;
            open = next;
            onOpenChange?.(next);
        },
    });
</script>

{@render children?.()}
