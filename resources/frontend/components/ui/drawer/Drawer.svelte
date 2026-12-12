<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { DrawerDirection } from '@/frontend/types/components/ui/drawer';

    import { onMount, untrack } from 'svelte';

    import { setDrawerContext } from '@/frontend/lib/ui/drawer/context';

    /**
     * define types
     *
     * vaul's Drawer.Root on top of Radix's Dialog.Root: renders no element, owns the open state and the drag.
     * Snap points, background scaling, nested drawers and the iOS/keyboard workarounds are not ported.
     */
    interface Props {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        modal?: boolean;
        direction?: DrawerDirection;
        dismissible?: boolean;
        handleOnly?: boolean;
        closeThreshold?: number;
        scrollLockTimeout?: number;
        autoFocus?: boolean;
        onDrag?: (event: PointerEvent, percentageDragged: number) => void;
        onRelease?: (event: PointerEvent | MouseEvent, open: boolean) => void;
        onClose?: () => void;
        onAnimationEnd?: (open: boolean) => void;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultOpen = false,
        open = $bindable(defaultOpen),
        onOpenChange,
        modal = true,
        direction = 'bottom',
        dismissible = true,
        handleOnly = false,
        closeThreshold = 0.25,
        scrollLockTimeout = 100,
        autoFocus = false,
        onDrag,
        onRelease,
        onClose,
        onAnimationEnd,
        children,
    }: Props = $props();

    /**
     * define variable
     *
     * vaul's constants, and its drag bookkeeping (refs in React, so plain variables here).
     */
    const DURATION = 0.5;
    const EASE = 'cubic-bezier(0.32, 0.72, 0, 1)';
    const VELOCITY_THRESHOLD = 0.4;
    const DRAG_CLASS = 'vaul-dragging';

    const id = $props.id();
    let trigger = $state.raw<HTMLElement | null>(null);
    let drawer: HTMLElement | null = null;
    let overlay: HTMLElement | null = null;
    let shouldAnimate = untrack(() => !defaultOpen);
    let isDragging = false;
    let isAllowedToDrag = false;
    let pointerStart = 0;
    let drawerHeight = 0;
    let drawerWidth = 0;
    let openTime: number | null = null;
    let dragStartTime: number | null = null;
    let lastTimeDragPrevented: number | null = null;

    const isVertical = $derived(direction === 'top' || direction === 'bottom');

    onMount(() => {
        const frame = requestAnimationFrame(() => (shouldAnimate = true));
        return () => cancelAnimationFrame(frame);
    });

    /**
     * define effect
     *
     * While open, smooth scrolling is turned off on <html> and the open time is noted (vaul): `open` may be
     * changed by the parent, so this can't live in an event handler.
     */
    $effect(() => {
        if (!open) return;
        const html = document.documentElement;
        const previous = html.style.scrollBehavior;
        html.style.scrollBehavior = 'auto';
        openTime = Date.now();
        return () => {
            html.style.scrollBehavior = previous;
        };
    });

    /**
     * write inline styles on an element that may be gone (vaul's `set`)
     */
    function setStyle(element: HTMLElement | null, styles: Record<string, string>) {
        if (!element) return;
        for (const [name, value] of Object.entries(styles)) element.style.setProperty(name, value);
    }

    /**
     * translate3d along the drawer's axis
     */
    function translate(value: number): string {
        return isVertical ? `translate3d(0, ${value}px, 0)` : `translate3d(${value}px, 0, 0)`;
    }

    /**
     * the current translation of an element along the drawer's axis, read from its computed matrix
     */
    function getTranslate(element: HTMLElement): number | null {
        const transform = getComputedStyle(element).transform;
        let matrix = transform.match(/^matrix3d\((.+)\)$/);
        if (matrix) return parseFloat(matrix[1].split(', ')[isVertical ? 13 : 12]);
        matrix = transform.match(/^matrix\((.+)\)$/);
        return matrix ? parseFloat(matrix[1].split(', ')[isVertical ? 5 : 4]) : null;
    }

    /**
     * rubber-band resistance when the drawer is pulled away from its edge
     */
    function dampenValue(value: number): number {
        return 8 * (Math.log(value + 1) - 2);
    }

    /**
     * change the open state and tell the consumer; onAnimationEnd follows once the slide is over
     */
    function setIsOpen(next: boolean) {
        if (next === open) return;
        open = next;
        onOpenChange?.(next);
        setTimeout(() => onAnimationEnd?.(next), DURATION * 1000);
    }

    /**
     * Radix's onOpenChange as vaul wraps it: a non-dismissible drawer ignores close requests
     */
    function handleOpenChange(next: boolean) {
        if (!dismissible && !next) return;
        if (!next) closeDrawer(true);
        setIsOpen(next);
    }

    /**
     * stop a drag without releasing it (the drawer is closing anyway)
     */
    function cancelDrag() {
        if (!isDragging || !drawer) return;
        drawer.classList.remove(DRAG_CLASS);
        isAllowedToDrag = false;
        isDragging = false;
    }

    /**
     * close from a drag, or finish a close Radix started (`fromWithin`)
     */
    function closeDrawer(fromWithin = false) {
        cancelDrag();
        onClose?.();
        if (!fromWithin) setIsOpen(false);
    }

    /**
     * snap the drawer and the overlay back to the open position
     */
    function resetDrawer() {
        setStyle(drawer, { transform: 'translate3d(0, 0, 0)', transition: `transform ${DURATION}s ${EASE}` });
        setStyle(overlay, { transition: `opacity ${DURATION}s ${EASE}`, opacity: '1' });
    }

    /**
     * Whether a pointer move on `target` may drag the drawer instead of scrolling or selecting text: not on
     * selects or [data-vaul-no-drag], not right after opening, not with selected text, and not while a
     * scrollable ancestor is scrolled away from its top.
     */
    function shouldDrag(target: Element, isDraggingInDirection: boolean): boolean {
        const highlightedText = window.getSelection()?.toString();
        const swipeAmount = drawer ? getTranslate(drawer) : null;
        const now = Date.now();
        if (target.tagName === 'SELECT') return false;
        if (target.closest('[data-vaul-no-drag]')) return false;
        if (direction === 'right' || direction === 'left') return true;
        if (openTime && now - openTime < 500) return false;
        if (swipeAmount !== null && (direction === 'bottom' ? swipeAmount > 0 : swipeAmount < 0)) return true;
        if (highlightedText && highlightedText.length > 0) return false;
        if (lastTimeDragPrevented && now - lastTimeDragPrevented < scrollLockTimeout && swipeAmount === 0) {
            lastTimeDragPrevented = now;
            return false;
        }
        if (isDraggingInDirection) {
            lastTimeDragPrevented = now;
            return false;
        }
        for (let element: Element | null = target; element; element = element.parentElement) {
            if (element.scrollHeight > element.clientHeight) {
                if (element.scrollTop !== 0) {
                    lastTimeDragPrevented = Date.now();
                    return false;
                }
                if (element.getAttribute('role') === 'dialog') return true;
            }
        }
        return true;
    }

    /**
     * pointer down on the drawer: measure it and capture the pointer
     */
    function handlePress(event: PointerEvent) {
        if (!dismissible) return;
        if (drawer && !drawer.contains(event.target as Node)) return;
        drawerHeight = drawer?.getBoundingClientRect().height || 0;
        drawerWidth = drawer?.getBoundingClientRect().width || 0;
        isDragging = true;
        dragStartTime = Date.now();
        (event.target as Element).setPointerCapture(event.pointerId);
        pointerStart = isVertical ? event.pageY : event.pageX;
    }

    /**
     * Follow the pointer: towards the edge the drawer moves 1:1 and the overlay fades; away from it the
     * drawer only gives a dampened pull.
     */
    function handleDrag(event: PointerEvent) {
        if (!drawer || !isDragging) return;
        const directionMultiplier = direction === 'bottom' || direction === 'right' ? 1 : -1;
        const draggedDistance = (pointerStart - (isVertical ? event.pageY : event.pageX)) * directionMultiplier;
        const isDraggingInDirection = draggedDistance > 0;
        const absDraggedDistance = Math.abs(draggedDistance);
        const percentageDragged = absDraggedDistance / (isVertical ? drawerHeight : drawerWidth);
        if (!isAllowedToDrag && !shouldDrag(event.target as Element, isDraggingInDirection)) return;
        drawer.classList.add(DRAG_CLASS);
        isAllowedToDrag = true;
        setStyle(drawer, { transition: 'none' });
        setStyle(overlay, { transition: 'none' });
        if (isDraggingInDirection) {
            setStyle(drawer, { transform: translate(Math.min(dampenValue(draggedDistance) * -1, 0) * directionMultiplier) });
            return;
        }
        onDrag?.(event, percentageDragged);
        setStyle(overlay, { opacity: `${1 - percentageDragged}`, transition: 'none' });
        setStyle(drawer, { transform: translate(absDraggedDistance * directionMultiplier) });
    }

    /**
     * Let go: a fast flick or a drag past `closeThreshold` of the drawer's size closes it, anything else
     * snaps it back.
     */
    function handleRelease(event: PointerEvent | MouseEvent | null) {
        if (!isDragging || !drawer) return;
        drawer.classList.remove(DRAG_CLASS);
        isAllowedToDrag = false;
        isDragging = false;
        const dragEndTime = Date.now();
        const swipeAmount = getTranslate(drawer);
        if (!event || !shouldDrag(event.target as Element, false) || !swipeAmount || Number.isNaN(swipeAmount)) return;
        if (dragStartTime === null) return;
        const distMoved = pointerStart - (isVertical ? event.pageY : event.pageX);
        const velocity = Math.abs(distMoved) / (dragEndTime - dragStartTime);
        if (direction === 'bottom' || direction === 'right' ? distMoved > 0 : distMoved < 0) {
            resetDrawer();
            onRelease?.(event, true);
            return;
        }
        if (velocity > VELOCITY_THRESHOLD) {
            closeDrawer();
            onRelease?.(event, false);
            return;
        }
        const rect = drawer.getBoundingClientRect();
        const visibleSize = isVertical ? Math.min(rect.height, window.innerHeight) : Math.min(rect.width, window.innerWidth);
        if (Math.abs(swipeAmount) >= visibleSize * closeThreshold) {
            closeDrawer();
            onRelease?.(event, false);
            return;
        }
        onRelease?.(event, true);
        resetDrawer();
    }

    /**
     * define injection
     */
    setDrawerContext({
        get open() {
            return open;
        },
        get modal() {
            return modal;
        },
        get direction() {
            return direction;
        },
        get dismissible() {
            return dismissible;
        },
        get handleOnly() {
            return handleOnly;
        },
        get autoFocus() {
            return autoFocus;
        },
        get shouldAnimate() {
            return shouldAnimate;
        },
        contentId: `${id}-content`,
        titleId: `${id}-title`,
        descriptionId: `${id}-description`,
        get trigger() {
            return trigger;
        },
        set trigger(node) {
            trigger = node;
        },
        get drawer() {
            return drawer;
        },
        set drawer(node) {
            drawer = node;
        },
        get overlay() {
            return overlay;
        },
        set overlay(node) {
            overlay = node;
        },
        setOpen: handleOpenChange,
        onPress: handlePress,
        onDrag: handleDrag,
        onRelease: handleRelease,
    });
</script>

{@render children?.()}
