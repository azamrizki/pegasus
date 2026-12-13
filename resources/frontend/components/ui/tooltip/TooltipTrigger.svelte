<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { onMount } from 'svelte';
    import { createAttachmentKey } from 'svelte/attachments';

    import { getTooltipContext } from '@/frontend/lib/ui/tooltip/context';

    /**
     * define types
     *
     * `child` replaces Radix's `asChild` (shadcn wraps a Button). Its props carry an attachment, so the child
     * element still becomes the anchor and the grace-area trigger when it spreads them.
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    type ButtonEvent<E extends Event> = E & { currentTarget: EventTarget & HTMLButtonElement };

    /**
     * define props
     */
    let {
        ref = $bindable(null),
        class: className,
        child,
        children,
        onpointermove,
        onpointerleave,
        onpointerdown,
        onfocus,
        onblur,
        onclick,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const tooltip = getTooltipContext();

    /**
     * define variable
     *
     * Plain flags (refs in Radix): a pointer press must not open the tooltip through the focus it causes, and a
     * pointer only opens it once per entry.
     */
    let isPointerDown = false;
    let hasPointerMoveOpened = false;
    const attachKey = createAttachmentKey();

    const track: Attachment<HTMLElement> = (node) => {
        tooltip.trigger = node;
        const detach = tooltip.popper.anchor(node);
        return () => {
            detach?.();
            if (tooltip.trigger === node) tooltip.trigger = null;
        };
    };

    const triggerProps = $derived({
        'aria-describedby': tooltip.open ? tooltip.contentId : undefined,
        'data-state': tooltip.stateAttribute,
        'data-slot': 'tooltip-trigger',
        ...rest,
        'onpointermove': handlePointerMove,
        'onpointerleave': handlePointerLeave,
        'onpointerdown': handlePointerDown,
        'onfocus': handleFocus,
        'onblur': handleBlur,
        'onclick': handleClick,
        [attachKey]: track,
    } as HTMLButtonAttributes);

    /** onMount's cleanup, not onDestroy: onDestroy also runs during SSR, where there is no document */
    onMount(() => () => document.removeEventListener('pointerup', handlePointerUp));

    /**
     * the press is over: focus may open the tooltip again
     */
    function handlePointerUp() {
        isPointerDown = false;
    }

    /**
     * open on the first mouse/pen move over the trigger (not while crossing to another tooltip's content)
     */
    function handlePointerMove(event: ButtonEvent<PointerEvent>) {
        onpointermove?.(event);
        if (event.defaultPrevented || event.pointerType === 'touch') return;
        if (!hasPointerMoveOpened && !tooltip.provider.isPointerInTransit) {
            tooltip.onTriggerEnter();
            hasPointerMoveOpened = true;
        }
    }

    /**
     * cancel a pending open; the content's grace area decides about closing
     */
    function handlePointerLeave(event: ButtonEvent<PointerEvent>) {
        onpointerleave?.(event);
        if (event.defaultPrevented) return;
        tooltip.onTriggerLeave();
        hasPointerMoveOpened = false;
    }

    /**
     * pressing the trigger closes the tooltip
     */
    function handlePointerDown(event: ButtonEvent<PointerEvent>) {
        onpointerdown?.(event);
        if (event.defaultPrevented) return;
        if (tooltip.open) tooltip.onClose();
        isPointerDown = true;
        document.addEventListener('pointerup', handlePointerUp, { once: true });
    }

    /**
     * keyboard focus opens it at once
     */
    function handleFocus(event: ButtonEvent<FocusEvent>) {
        onfocus?.(event);
        if (!event.defaultPrevented && !isPointerDown) tooltip.onOpen();
    }

    /**
     * close when focus leaves the trigger
     */
    function handleBlur(event: ButtonEvent<FocusEvent>) {
        onblur?.(event);
        if (!event.defaultPrevented) tooltip.onClose();
    }

    /**
     * activating the trigger closes the tooltip
     */
    function handleClick(event: ButtonEvent<MouseEvent>) {
        onclick?.(event);
        if (!event.defaultPrevented) tooltip.onClose();
    }
</script>

{#if child}
    {@render child({ props: triggerProps as Record<string, unknown> })}
{:else}
    <button bind:this={ref} {...triggerProps} class={['ui-tooltip-trigger', className]}>
        {@render children?.()}
    </button>
{/if}
