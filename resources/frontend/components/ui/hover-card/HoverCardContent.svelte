<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/components/core/composables/useDismissableLayer.svelte';
    import type { Align, Side } from '@/frontend/components/core/composables/usePopper.svelte';

    import { dismissableLayer } from '@/frontend/components/core/composables/useDismissableLayer.svelte';
    import { usePresence } from '@/frontend/components/core/composables/usePresence.svelte';

    import Portal from '@/frontend/components/core/Portal.svelte';

    import { getHoverCardContext } from './context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        side?: Side;
        sideOffset?: number;
        align?: Align;
        alignOffset?: number;
        avoidCollisions?: boolean;
        collisionPadding?: number | Partial<Record<Side, number>>;
        sticky?: 'partial' | 'always';
        hideWhenDetached?: boolean;
        forceMount?: boolean;
        onEscapeKeyDown?: (event: KeyboardEvent) => void;
        onPointerDownOutside?: (event: PointerDownOutsideEvent) => void;
        onFocusOutside?: (event: FocusOutsideEvent) => void;
        onInteractOutside?: (event: PointerDownOutsideEvent | FocusOutsideEvent) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    type DivEvent<E extends Event> = E & { currentTarget: EventTarget & HTMLDivElement };

    /**
     * define props
     */
    let {
        side = 'bottom',
        sideOffset = 4,
        align = 'center',
        alignOffset = 0,
        avoidCollisions = true,
        collisionPadding = 0,
        sticky = 'partial',
        hideWhenDetached = false,
        forceMount = false,
        onEscapeKeyDown,
        onPointerDownOutside,
        onFocusOutside,
        onInteractOutside,
        onpointerenter,
        onpointerleave,
        onpointerdown,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const hoverCard = getHoverCardContext();

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || hoverCard.open);

    /**
     * define variable
     *
     * While a press that started in the card is held, text selection stays inside the card.
     */
    let containSelection = $state(false);

    const style = [
        '--radix-hover-card-content-transform-origin: var(--radix-popper-transform-origin)',
        '--radix-hover-card-content-available-width: var(--radix-popper-available-width)',
        '--radix-hover-card-content-available-height: var(--radix-popper-available-height)',
        '--radix-hover-card-trigger-width: var(--radix-popper-anchor-width)',
        '--radix-hover-card-trigger-height: var(--radix-popper-anchor-height)',
    ].join('; ');

    /**
     * block selecting page text while a selection is being dragged inside the card
     */
    const selectionLock: Attachment<HTMLElement> = () => {
        if (!containSelection) return;
        const body = document.body;
        const original = body.style.userSelect || body.style.webkitUserSelect;
        body.style.userSelect = 'none';
        body.style.webkitUserSelect = 'none';
        return () => {
            body.style.userSelect = original;
            body.style.webkitUserSelect = original;
        };
    };

    /**
     * end of a press anywhere: remember whether it left a text selection, which keeps the card open
     */
    const selectionTracking: Attachment<HTMLElement> = () => {
        const handlePointerUp = () => {
            containSelection = false;
            hoverCard.isPointerDownOnContent = false;
            setTimeout(() => {
                if (document.getSelection()?.toString() !== '') hoverCard.hasSelection = true;
            });
        };
        document.addEventListener('pointerup', handlePointerUp);
        return () => {
            document.removeEventListener('pointerup', handlePointerUp);
            hoverCard.hasSelection = false;
            hoverCard.isPointerDownOnContent = false;
        };
    };

    /**
     * Radix takes the card's links and buttons out of the tab order (the card is a pointer-only preview);
     * it re-applies this on every render, so watch the content for new elements.
     */
    const untabbable: Attachment<HTMLElement> = (node) => {
        const apply = () => {
            const walker = document.createTreeWalker(node, NodeFilter.SHOW_ELEMENT, {
                acceptNode: (element) =>
                    (element as HTMLElement).tabIndex >= 0 ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP,
            });
            while (walker.nextNode()) (walker.currentNode as HTMLElement).setAttribute('tabindex', '-1');
        };
        apply();
        const observer = new MutationObserver(apply);
        observer.observe(node, { childList: true, subtree: true });
        return () => observer.disconnect();
    };

    /**
     * the pointer is on the card: keep it open (cancel a pending close)
     */
    function handlePointerEnter(event: DivEvent<PointerEvent>) {
        onpointerenter?.(event);
        if (!event.defaultPrevented && event.pointerType !== 'touch') hoverCard.onOpen();
    }

    /**
     * leaving the card closes it after the delay
     */
    function handlePointerLeave(event: DivEvent<PointerEvent>) {
        onpointerleave?.(event);
        if (!event.defaultPrevented && event.pointerType !== 'touch') hoverCard.onClose();
    }

    /**
     * a press inside the card starts a contained selection
     */
    function handlePointerDown(event: DivEvent<PointerEvent>) {
        onpointerdown?.(event);
        if (event.defaultPrevented) return;
        if (event.currentTarget.contains(event.target as Node)) containSelection = true;
        hoverCard.hasSelection = false;
        hoverCard.isPointerDownOnContent = true;
    }

    /**
     * the card never closes because focus moved elsewhere
     */
    function handleFocusOutside(event: FocusOutsideEvent) {
        onFocusOutside?.(event);
        event.preventDefault();
    }
</script>

{#if presence.isPresent}
    <Portal>
        <div
            data-radix-popper-content-wrapper=""
            style={hoverCard.popper.wrapperStyle}
            {@attach hoverCard.popper.floating(() => ({ side, sideOffset, align, alignOffset, avoidCollisions, collisionPadding, sticky, hideWhenDetached }))}
        >
            <div
                bind:this={ref}
                data-side={hoverCard.popper.placedSide}
                data-align={hoverCard.popper.placedAlign}
                data-state={hoverCard.open ? 'open' : 'closed'}
                data-slot="hover-card-content"
                class={['ui-hover-card-content', className]}
                style="{style};{containSelection ? ' user-select: text; -webkit-user-select: text;' : ''} {hoverCard.popper.isPositioned
                    ? ''
                    : 'animation: none;'}"
                {...rest}
                onpointerenter={handlePointerEnter}
                onpointerleave={handlePointerLeave}
                onpointerdown={handlePointerDown}
                {@attach presence.attach}
                {@attach selectionLock}
                {@attach selectionTracking}
                {@attach untabbable}
                {@attach dismissableLayer(() => ({
                    onEscapeKeyDown,
                    onPointerDownOutside,
                    onFocusOutside: handleFocusOutside,
                    onInteractOutside,
                    onDismiss: hoverCard.onDismiss,
                }))}
            >
                {@render children?.()}
            </div>
        </div>
    </Portal>
{/if}
