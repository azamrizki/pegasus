<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAnchorAttributes } from 'svelte/elements';

    import { createAttachmentKey } from 'svelte/attachments';

    import { getHoverCardContext } from '@/frontend/lib/ui/hover-card/context';

    /**
     * define types
     *
     * Radix's trigger is a link. `child` replaces Radix's `asChild` (shadcn wraps a Button); its props carry an
     * attachment, so the child element still becomes the anchor when it spreads them.
     */
    interface Props extends HTMLAnchorAttributes {
        ref?: HTMLAnchorElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    type AnchorEvent<E extends Event> = E & { currentTarget: EventTarget & HTMLAnchorElement };

    /**
     * define props
     */
    let {
        ref = $bindable(null),
        class: className,
        child,
        children,
        onpointerenter,
        onpointerleave,
        onfocus,
        onblur,
        ontouchstart,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const hoverCard = getHoverCardContext();

    /**
     * define variable
     */
    const attachKey = createAttachmentKey();
    const track: Attachment<HTMLElement> = (node) => hoverCard.popper.anchor(node);

    const triggerProps = $derived({
        'data-state': hoverCard.open ? 'open' : 'closed',
        'data-slot': 'hover-card-trigger',
        ...rest,
        'onpointerenter': handlePointerEnter,
        'onpointerleave': handlePointerLeave,
        'onfocus': handleFocus,
        'onblur': handleBlur,
        'ontouchstart': handleTouchStart,
        [attachKey]: track,
    } as HTMLAnchorAttributes);

    /**
     * a mouse or pen entering the trigger opens the card after the delay
     */
    function handlePointerEnter(event: AnchorEvent<PointerEvent>) {
        onpointerenter?.(event);
        if (!event.defaultPrevented && event.pointerType !== 'touch') hoverCard.onOpen();
    }

    /**
     * leaving it closes the card after the delay
     */
    function handlePointerLeave(event: AnchorEvent<PointerEvent>) {
        onpointerleave?.(event);
        if (!event.defaultPrevented && event.pointerType !== 'touch') hoverCard.onClose();
    }

    /**
     * keyboard focus opens it too (after the same delay)
     */
    function handleFocus(event: AnchorEvent<FocusEvent>) {
        onfocus?.(event);
        if (!event.defaultPrevented) hoverCard.onOpen();
    }

    /**
     * losing focus closes it after the delay
     */
    function handleBlur(event: AnchorEvent<FocusEvent>) {
        onblur?.(event);
        if (!event.defaultPrevented) hoverCard.onClose();
    }

    /**
     * like Radix, keep touch from emulating a hover
     */
    function handleTouchStart(event: AnchorEvent<TouchEvent>) {
        ontouchstart?.(event);
        if (!event.defaultPrevented) event.preventDefault();
    }
</script>

{#if child}
    {@render child({ props: triggerProps as Record<string, unknown> })}
{:else}
    <a bind:this={ref} {...triggerProps} class={['ui-hover-card-trigger', className]}>
        {@render children?.()}
    </a>
{/if}
