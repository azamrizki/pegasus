<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/components/core/composables/useDismissableLayer.svelte';

    import { onMount } from 'svelte';
    import { dismissableLayer } from '@/frontend/components/core/composables/useDismissableLayer.svelte';
    import { focus, focusScope, useFocusGuards } from '@/frontend/components/core/composables/useFocusScope.svelte';
    import { usePresence } from '@/frontend/components/core/composables/usePresence.svelte';
    import { hideOthers } from '@/frontend/components/core/composables/useScrollLock';

    import DrawerOverlay from './DrawerOverlay.svelte';
    import DrawerPortal from './DrawerPortal.svelte';
    import { getDrawerContext } from './context';

    /**
     * define types
     *
     * shadcn's DrawerContent: portal, overlay, and vaul's Drawer.Content (a Radix Dialog.Content that
     * forwards its pointer events to the drag) with shadcn's handle bar on top.
     */
    type DivEvent<E extends Event> = E & { currentTarget: EventTarget & HTMLDivElement };

    interface Props extends HTMLAttributes<HTMLDivElement> {
        forceMount?: boolean;
        onOpenAutoFocus?: (event: Event) => void;
        onCloseAutoFocus?: (event: Event) => void;
        onEscapeKeyDown?: (event: KeyboardEvent) => void;
        onPointerDownOutside?: (event: PointerDownOutsideEvent) => void;
        onFocusOutside?: (event: FocusOutsideEvent) => void;
        onInteractOutside?: (event: PointerDownOutsideEvent | FocusOutsideEvent) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        forceMount = false,
        onOpenAutoFocus,
        onCloseAutoFocus,
        onEscapeKeyDown,
        onPointerDownOutside,
        onFocusOutside,
        onInteractOutside,
        onpointerdown,
        onpointermove,
        onpointerup,
        onpointerout,
        oncontextmenu,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const drawer = getDrawerContext();

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || drawer.open);

    onMount(() => useFocusGuards());

    /**
     * define variable
     *
     * `animate` is read again only when `open` changes, like vaul's ref read during a render: a drawer opened
     * by default keeps its first-frame "no animation" until it closes.
     */
    const animate = $derived.by(() => {
        void drawer.open;
        return drawer.shouldAnimate;
    });

    let pointerStart: { x: number; y: number } | null = null;
    let lastKnownPointerEvent: PointerEvent | null = null;
    let wasBeyondThePoint = false;
    let interactedOutside = false;
    let pointerDownOutside = false;

    /**
     * register the element as the one the drag moves
     */
    const track: Attachment<HTMLElement> = (node) => {
        drawer.drawer = node;
        return () => {
            if (drawer.drawer === node) drawer.drawer = null;
        };
    };

    /**
     * modal content hides the rest of the page from assistive technology
     */
    function modalEffects(node: HTMLElement) {
        if (drawer.modal) return hideOthers([node]);
    }

    /**
     * Whether a pointer move goes along the drawer's axis towards its edge; once it went past the small start
     * threshold, any move counts until the pointer is released (vaul's isDeltaInDirection).
     */
    function isDeltaInDirection(delta: { x: number; y: number }, threshold: number): boolean {
        if (wasBeyondThePoint) return true;
        const deltaX = Math.abs(delta.x);
        const deltaY = Math.abs(delta.y);
        const isDeltaX = deltaX > deltaY;
        const factor = drawer.direction === 'bottom' || drawer.direction === 'right' ? 1 : -1;
        if (drawer.direction === 'left' || drawer.direction === 'right') {
            if (!(delta.x * factor < 0) && deltaX <= threshold) return isDeltaX;
        } else if (!(delta.y * factor < 0) && deltaY <= threshold) return !isDeltaX;
        wasBeyondThePoint = true;
        return true;
    }

    /**
     * start a possible drag
     */
    function handlePointerDown(event: DivEvent<PointerEvent>) {
        if (drawer.handleOnly) return;
        onpointerdown?.(event);
        pointerStart = { x: event.pageX, y: event.pageY };
        drawer.onPress(event);
    }

    /**
     * drag once the move goes along the drawer's axis; a sideways move gives the gesture up
     */
    function handlePointerMove(event: DivEvent<PointerEvent>) {
        lastKnownPointerEvent = event;
        if (drawer.handleOnly) return;
        onpointermove?.(event);
        if (!pointerStart) return;
        const delta = { x: event.pageX - pointerStart.x, y: event.pageY - pointerStart.y };
        const threshold = event.pointerType === 'touch' ? 10 : 2;
        if (isDeltaInDirection(delta, threshold)) drawer.onDrag(event);
        else if (Math.abs(delta.x) > threshold || Math.abs(delta.y) > threshold) pointerStart = null;
    }

    /**
     * end the gesture and let the root decide between closing and snapping back
     */
    function release(event: PointerEvent | MouseEvent | null) {
        pointerStart = null;
        wasBeyondThePoint = false;
        drawer.onRelease(event);
    }

    /**
     * pointer up ends the drag
     */
    function handlePointerUp(event: DivEvent<PointerEvent>) {
        onpointerup?.(event);
        release(event);
    }

    /**
     * leaving the drawer ends the drag at the last known position
     */
    function handlePointerOut(event: DivEvent<PointerEvent>) {
        onpointerout?.(event);
        release(lastKnownPointerEvent);
    }

    /**
     * a context menu interrupts the gesture
     */
    function handleContextMenu(event: DivEvent<MouseEvent>) {
        oncontextmenu?.(event);
        if (lastKnownPointerEvent) release(lastKnownPointerEvent);
    }

    /**
     * vaul leaves focus where it was on open unless `autoFocus` is set
     */
    function handleOpenAutoFocus(event: Event) {
        onOpenAutoFocus?.(event);
        if (!drawer.autoFocus) event.preventDefault();
    }

    /**
     * vaul: a non-modal drawer never closes from outside; Radix modal: right click or ctrl+click doesn't either
     */
    function handlePointerDownOutside(event: PointerDownOutsideEvent) {
        onPointerDownOutside?.(event);
        if (!drawer.modal || event.defaultPrevented) {
            event.preventDefault();
            return;
        }
        const original = event.detail.originalEvent;
        if (original.button === 2 || (original.button === 0 && original.ctrlKey)) event.preventDefault();
    }

    /**
     * focus moving outside never closes the drawer (vaul for non-modal, Radix for modal)
     */
    function handleFocusOutside(event: FocusOutsideEvent) {
        onFocusOutside?.(event);
        event.preventDefault();
    }

    /**
     * Radix's non-modal rules: pressing the trigger is not outside, and focus after a pointer-down outside stays
     */
    function handleInteractOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        onInteractOutside?.(event);
        if (drawer.modal) return;
        if (!event.defaultPrevented) {
            interactedOutside = true;
            if (event.detail.originalEvent.type === 'pointerdown') pointerDownOutside = true;
        }
        if (drawer.trigger?.contains(event.target as Node)) event.preventDefault();
        if (event.detail.originalEvent.type === 'focusin' && pointerDownOutside) event.preventDefault();
    }

    /**
     * give focus back to the trigger on close
     */
    function handleCloseAutoFocus(event: Event) {
        onCloseAutoFocus?.(event);
        if (!event.defaultPrevented) {
            if (drawer.modal || !interactedOutside) focus(drawer.trigger);
            event.preventDefault();
        }
        interactedOutside = false;
        pointerDownOutside = false;
    }
</script>

<DrawerPortal>
    <DrawerOverlay />
    {#if presence.isPresent}
        <div
            bind:this={ref}
            id={drawer.contentId}
            role="dialog"
            tabindex="-1"
            aria-labelledby={drawer.titleId}
            aria-describedby={drawer.descriptionId}
            data-slot="drawer-content"
            data-state={drawer.open ? 'open' : 'closed'}
            data-vaul-drawer-direction={drawer.direction}
            data-vaul-drawer=""
            data-vaul-delayed-snap-points="false"
            data-vaul-snap-points="false"
            data-vaul-custom-container="false"
            data-vaul-animate={animate ? 'true' : 'false'}
            class={['ui-drawer-content', 'group/drawer-content', className]}
            style="pointer-events: auto;"
            {...rest}
            onpointerdown={handlePointerDown}
            onpointermove={handlePointerMove}
            onpointerup={handlePointerUp}
            onpointerout={handlePointerOut}
            oncontextmenu={handleContextMenu}
            {@attach track}
            {@attach presence.attach}
            {@attach modalEffects}
            {@attach dismissableLayer(() => ({
                disableOutsidePointerEvents: drawer.modal && drawer.open,
                onEscapeKeyDown,
                onPointerDownOutside: handlePointerDownOutside,
                onFocusOutside: handleFocusOutside,
                onInteractOutside: handleInteractOutside,
                onDismiss: () => drawer.setOpen(false),
            }))}
            {@attach focusScope(() => ({ trapped: drawer.modal && drawer.open, loop: true, onMountAutoFocus: handleOpenAutoFocus, onUnmountAutoFocus: handleCloseAutoFocus }))}
        >
            <div class="ui-drawer-content-handle"></div>
            {@render children?.()}
        </div>
    {/if}
</DrawerPortal>
