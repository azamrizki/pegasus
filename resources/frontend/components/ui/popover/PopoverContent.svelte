<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/components/core/composables/useDismissableLayer.svelte';
    import type { Align, Side } from '@/frontend/components/core/composables/usePopper.svelte';

    import { onMount } from 'svelte';
    import { dismissableLayer } from '@/frontend/components/core/composables/useDismissableLayer.svelte';
    import { focus, focusScope, useFocusGuards } from '@/frontend/components/core/composables/useFocusScope.svelte';
    import { usePresence } from '@/frontend/components/core/composables/usePresence.svelte';
    import { hideOthers, lockScroll } from '@/frontend/components/core/composables/useScrollLock';

    import Portal from '@/frontend/components/core/Portal.svelte';

    import { getPopoverContext } from './context';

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
        side = 'bottom',
        sideOffset = 4,
        align = 'center',
        alignOffset = 0,
        avoidCollisions = true,
        collisionPadding = 0,
        sticky = 'partial',
        hideWhenDetached = false,
        forceMount = false,
        onOpenAutoFocus,
        onCloseAutoFocus,
        onEscapeKeyDown,
        onPointerDownOutside,
        onFocusOutside,
        onInteractOutside,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const popover = getPopoverContext();

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || popover.open);

    onMount(() => useFocusGuards());

    /**
     * define variable
     *
     * Radix's non-modal popover remembers outside interactions so closing doesn't steal focus back.
     */
    let interactedOutside = false;
    let pointerDownOutside = false;

    const style = [
        '--radix-popover-content-transform-origin: var(--radix-popper-transform-origin)',
        '--radix-popover-content-available-width: var(--radix-popper-available-width)',
        '--radix-popover-content-available-height: var(--radix-popper-available-height)',
        '--radix-popover-trigger-width: var(--radix-popper-anchor-width)',
        '--radix-popover-trigger-height: var(--radix-popper-anchor-height)',
    ].join('; ');

    /**
     * modal popovers lock scroll and hide the rest of the page from assistive technology while open
     */
    function modalEffects(node: HTMLElement) {
        if (!popover.modal) return;
        const unlock = lockScroll();
        const reveal = hideOthers([node]);
        return () => {
            unlock();
            reveal();
        };
    }

    /**
     * Radix's outside-interaction rules for both popover modes
     */
    function handleInteractOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        onInteractOutside?.(event);
        if (popover.modal) return;
        if (!event.defaultPrevented) {
            interactedOutside = true;
            if (event.detail.originalEvent.type === 'pointerdown') pointerDownOutside = true;
        }
        if (popover.trigger?.contains(event.target as Node)) event.preventDefault();
        if (event.detail.originalEvent.type === 'focusin' && pointerDownOutside) event.preventDefault();
    }

    /**
     * modal: a right click outside or a focus outside doesn't close it
     */
    function handlePointerDownOutside(event: PointerDownOutsideEvent) {
        onPointerDownOutside?.(event);
        const original = event.detail.originalEvent;
        if (popover.modal && original.button === 2) event.preventDefault();
    }

    /**
     * modal popovers ignore focus moving outside (it can only happen programmatically)
     */
    function handleFocusOutside(event: FocusOutsideEvent) {
        onFocusOutside?.(event);
        if (popover.modal) event.preventDefault();
    }

    /**
     * give focus back to the trigger on close, unless the user already moved on elsewhere
     */
    function handleCloseAutoFocus(event: Event) {
        onCloseAutoFocus?.(event);
        if (!event.defaultPrevented) {
            if (popover.modal || !interactedOutside) focus(popover.trigger);
            event.preventDefault();
        }
        interactedOutside = false;
        pointerDownOutside = false;
    }
</script>

{#if presence.isPresent}
    <Portal>
        <div
            data-radix-popper-content-wrapper=""
            style={popover.popper.wrapperStyle}
            {@attach popover.popper.floating(() => ({ side, sideOffset, align, alignOffset, avoidCollisions, collisionPadding, sticky, hideWhenDetached }))}
        >
            <div
                bind:this={ref}
                id={popover.contentId}
                role="dialog"
                tabindex="-1"
                data-slot="popover-content"
                data-state={popover.open ? 'open' : 'closed'}
                data-side={popover.popper.placedSide}
                data-align={popover.popper.placedAlign}
                class={['ui-popover-content', className]}
                style="{style}; {popover.popper.isPositioned ? '' : 'animation: none;'}"
                {...rest}
                {@attach presence.attach}
                {@attach modalEffects}
                {@attach dismissableLayer(() => ({
                    disableOutsidePointerEvents: popover.modal && popover.open,
                    onEscapeKeyDown,
                    onPointerDownOutside: handlePointerDownOutside,
                    onFocusOutside: handleFocusOutside,
                    onInteractOutside: handleInteractOutside,
                    onDismiss: () => popover.setOpen(false),
                }))}
                {@attach focusScope(() => ({ trapped: popover.modal && popover.open, loop: true, onMountAutoFocus: onOpenAutoFocus, onUnmountAutoFocus: handleCloseAutoFocus }))}
            >
                {@render children?.()}
            </div>
        </div>
    </Portal>
{/if}
