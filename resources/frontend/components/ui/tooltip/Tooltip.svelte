<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { TooltipState } from '@/frontend/lib/ui/tooltip/context';

    import { onDestroy } from 'svelte';
    import { usePopper } from '@/frontend/lib/core/composables/usePopper.svelte';

    import {
        getTooltipProviderContext,
        hasTooltipProviderContext,
        setTooltipContext,
        setTooltipProviderContext,
    } from '@/frontend/lib/ui/tooltip/context';
    import { createTooltipProvider } from '@/frontend/lib/ui/tooltip/provider';

    /**
     * define types
     *
     * Like Radix's Tooltip.Root, the root renders no element of its own. Without a TooltipProvider above it,
     * it provides one itself with shadcn's defaults (delayDuration 0), as shadcn's Tooltip used to.
     */
    interface Props {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        delayDuration?: number;
        disableHoverableContent?: boolean;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultOpen = false,
        open = $bindable(defaultOpen),
        onOpenChange,
        delayDuration: delayDurationProp,
        disableHoverableContent: disableHoverableContentProp,
        children,
    }: Props = $props();

    /**
     * define initialization
     *
     * The provider comes from a TooltipProvider above, or is created here when there is none.
     */
    const popper = usePopper();

    let provider = hasTooltipProviderContext() ? getTooltipProviderContext() : null;
    if (!provider) {
        const [fallback, cleanup] = createTooltipProvider(() => ({
            delayDuration: 0,
            skipDelayDuration: 300,
            disableHoverableContent: false,
        }));
        provider = setTooltipProviderContext(fallback);
        onDestroy(cleanup);
    }
    const shared = provider;

    /**
     * define variable
     *
     * `wasOpenDelayed` is a plain flag (a ref in Radix): the state attribute only re-reads it when `open` changes.
     */
    const contentId = $props.id();
    let trigger = $state.raw<HTMLElement | null>(null);
    let openTimer = 0;
    let wasOpenDelayed = false;

    const delayDuration = $derived(delayDurationProp ?? shared.delayDuration);
    const disableHoverableContent = $derived(disableHoverableContentProp ?? shared.disableHoverableContent);
    const stateAttribute: TooltipState = $derived(open ? (wasOpenDelayed ? 'delayed-open' : 'instant-open') : 'closed');

    /** plain clearTimeout: onDestroy also runs during SSR, where there is no window */
    onDestroy(() => clearTimeout(openTimer));

    /**
     * define injection
     */
    setTooltipContext({
        get open() {
            return open;
        },
        get stateAttribute() {
            return stateAttribute;
        },
        contentId,
        get disableHoverableContent() {
            return disableHoverableContent;
        },
        popper,
        provider: shared,
        get trigger() {
            return trigger;
        },
        set trigger(node) {
            trigger = node;
        },
        onTriggerEnter: () => {
            if (shared.isOpenDelayed) handleDelayedOpen();
            else handleOpen();
        },
        onTriggerLeave: () => {
            if (disableHoverableContent) handleClose();
            else {
                clearTimeout(openTimer);
                openTimer = 0;
            }
        },
        onOpen: handleOpen,
        onClose: handleClose,
    });

    /**
     * change the open state; opening tells the provider and closes every other tooltip (the event names this
     * one, so its own content, still mounted while its exit animation runs, does not close it again)
     */
    function setOpen(next: boolean) {
        if (next === open) return;
        open = next;
        if (next) {
            shared.onOpen();
            document.dispatchEvent(new CustomEvent('tooltip.open', { detail: contentId }));
        } else shared.onClose();
        onOpenChange?.(next);
    }

    /**
     * open now (focus, or a pointer within the skip window)
     */
    function handleOpen() {
        clearTimeout(openTimer);
        openTimer = 0;
        wasOpenDelayed = false;
        setOpen(true);
    }

    /**
     * close now and drop a pending open
     */
    function handleClose() {
        clearTimeout(openTimer);
        openTimer = 0;
        setOpen(false);
    }

    /**
     * open after the delay
     */
    function handleDelayedOpen() {
        clearTimeout(openTimer);
        openTimer = window.setTimeout(() => {
            wasOpenDelayed = true;
            setOpen(true);
            openTimer = 0;
        }, delayDuration);
    }
</script>

{@render children?.()}
