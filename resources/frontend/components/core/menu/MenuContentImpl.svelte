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
    import { focusScope, useFocusGuards } from '@/frontend/components/core/composables/useFocusScope.svelte';
    import {
        FIRST_LAST_KEYS,
        LAST_KEYS,
        MenuContentState,
        composeEventHandlers,
        focusFirst,
        whenMouse,
    } from '@/frontend/components/core/composables/useMenu.svelte';
    import { usePresence } from '@/frontend/components/core/composables/usePresence.svelte';
    import { hideOthers, lockScroll } from '@/frontend/components/core/composables/useScrollLock';

    import Portal from '@/frontend/components/core/Portal.svelte';

    import {
        getMenuContext,
        getMenuContentContext,
        getMenuRootContext,
        hasMenuContentContext,
        setMenuContentContext,
    } from './context';

    /**
     * define types
     *
     * Radix's MenuContentImpl, shared by the root content and every submenu: Presence, Portal, the popper
     * wrapper, FocusScope, DismissableLayer, the vertical roving focus group and typeahead.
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
        loop?: boolean;
        forceMount?: boolean;
        /** keep focus inside while open (modal root content) */
        trapFocus?: boolean;
        disableOutsidePointerEvents?: boolean;
        /** lock page scroll and hide the rest of the page from assistive technology (modal root content) */
        disableOutsideScroll?: boolean;
        /** the component's CSS variable aliases (`--radix-dropdown-menu-content-transform-origin: …`) */
        cssVars?: string;
        onOpenAutoFocus?: (event: Event) => void;
        onCloseAutoFocus?: (event: Event) => void;
        onEntryFocus?: (event: Event) => void;
        onEscapeKeyDown?: (event: KeyboardEvent) => void;
        onPointerDownOutside?: (event: PointerDownOutsideEvent) => void;
        onFocusOutside?: (event: FocusOutsideEvent) => void;
        onInteractOutside?: (event: PointerDownOutsideEvent | FocusOutsideEvent) => void;
        onDismiss?: () => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        side = 'bottom',
        sideOffset = 0,
        align = 'center',
        alignOffset = 0,
        avoidCollisions = true,
        collisionPadding = 0,
        sticky = 'partial',
        hideWhenDetached = false,
        loop = false,
        forceMount = false,
        trapFocus = false,
        disableOutsidePointerEvents = false,
        disableOutsideScroll = false,
        cssVars = '',
        onOpenAutoFocus,
        onCloseAutoFocus,
        onEntryFocus,
        onEscapeKeyDown,
        onPointerDownOutside,
        onFocusOutside,
        onInteractOutside,
        onDismiss,
        ref = $bindable(null),
        style: consumerStyle,
        onkeydown,
        onfocusout,
        onpointermove,
        onfocus,
        onmousedown,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const root = getMenuRootContext();
    const menu = getMenuContext();
    const parent = hasMenuContentContext() ? getMenuContentContext() : null;

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || menu.open);
    const state = new MenuContentState();

    onMount(() => useFocusGuards());

    /**
     * define injection
     *
     * A submenu lives in its own portal, so a keydown there can't bubble to this content through the DOM.
     * `bubbleKeyDown` replays it on the consumer handler of every content above, as React does.
     */
    setMenuContentContext({
        state,
        get loop() {
            return loop;
        },
        bubbleKeyDown: (event) => {
            onkeydown?.(event as Parameters<NonNullable<typeof onkeydown>>[0]);
            parent?.bubbleKeyDown(event);
        },
    });

    /**
     * define variable
     *
     * The layer is attached before the focus scope: its auto focus must find the layer registered (Radix's
     * DismissableLayer effect runs before FocusScope's), or a parent non-modal layer would see focus outside.
     */
    let isClickFocus = false;

    /**
     * register the content element with its menu level and the item state
     */
    function track(node: HTMLElement) {
        state.content = node;
        menu.content = node;
        return () => {
            state.destroy();
            if (menu.content === node) menu.content = null;
            if (state.content === node) state.content = null;
        };
    }

    /**
     * modal root content: lock scrolling and hide the rest of the page from assistive technology
     */
    function modalEffects(node: HTMLElement) {
        if (!disableOutsideScroll) return;
        const unlock = lockScroll();
        const reveal = hideOthers([node]);
        return () => {
            unlock();
            reveal();
        };
    }

    /**
     * mount auto focus: the content itself takes focus (items get it from the keyboard or the pointer)
     */
    function handleMountAutoFocus(event: Event) {
        composeEventHandlers(onOpenAutoFocus, (inner: Event) => {
            inner.preventDefault();
            state.content?.focus({ preventScroll: true });
        })(event);
    }

    /**
     * typeahead, Tab blocked, and the first/last item from the content itself (MenuContentImpl onKeyDown)
     */
    function handleKeyDown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydown?.(event);
        if (!event.defaultPrevented) {
            const target = event.target as HTMLElement;
            const isKeyDownInside = target.closest('[data-radix-menu-content]') === event.currentTarget;
            const isModifierKey = event.ctrlKey || event.altKey || event.metaKey;
            const isCharacterKey = event.key.length === 1;
            if (isKeyDownInside) {
                if (event.key === 'Tab') event.preventDefault();
                if (!isModifierKey && isCharacterKey) state.handleTypeaheadSearch(event.key);
            }
            if (event.target === state.content && FIRST_LAST_KEYS.includes(event.key)) {
                event.preventDefault();
                const candidates = state.getCandidates();
                if (LAST_KEYS.includes(event.key)) candidates.reverse();
                focusFirst(candidates);
            }
        }
        parent?.bubbleKeyDown(event);
    }

    /**
     * focus leaving the content drops the typeahead buffer
     */
    function handleFocusOut(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onfocusout?.(event);
        if (!event.defaultPrevented && !event.currentTarget.contains(event.target as Node)) state.clearSearch();
    }

    /**
     * pointer direction, for the submenu grace area
     */
    function handlePointerMove(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointermove?.(event);
        if (!event.defaultPrevented) whenMouse((inner: PointerEvent) => state.trackPointer(inner))(event);
    }

    /**
     * a click on the content must not trigger the roving entry focus
     */
    function handleMouseDown(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onmousedown?.(event);
        isClickFocus = true;
    }

    /**
     * RovingFocusGroup entry focus: keyboard focus on the content moves on to the current or first item
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onfocus?.(event);
        if (event.target === event.currentTarget && !isClickFocus) {
            const entryFocus = new CustomEvent('rovingFocusGroup.onEntryFocus', { bubbles: false, cancelable: true });
            onEntryFocus?.(entryFocus);
            if (!entryFocus.defaultPrevented && !root.isUsingKeyboard) entryFocus.preventDefault();
            if (!entryFocus.defaultPrevented) {
                const items = state.getItems().filter((item) => !item.disabled());
                const current = items.find((item) => item.id === state.currentItemId);
                focusFirst([current?.node, ...items.map((item) => item.node)], { preventScroll: true });
            }
        }
        isClickFocus = false;
    }
</script>

{#if presence.isPresent}
    <Portal>
        <div
            data-radix-popper-content-wrapper=""
            dir={root.dir}
            style={menu.popper.wrapperStyle}
            {@attach menu.popper.floating(() => ({ side, sideOffset, align, alignOffset, avoidCollisions, collisionPadding, sticky, hideWhenDetached }))}
        >
            <div
                bind:this={ref}
                data-side={menu.popper.placedSide}
                data-align={menu.popper.placedAlign}
                role="menu"
                aria-orientation="vertical"
                data-state={menu.open ? 'open' : 'closed'}
                data-radix-menu-content=""
                dir={root.dir}
                tabindex="-1"
                data-orientation="vertical"
                {...rest}
                style="outline: none; {cssVars}{consumerStyle ? `; ${consumerStyle}` : ''}"
                style:animation={menu.popper.isPositioned ? undefined : 'none'}
                onkeydown={handleKeyDown}
                onfocusout={handleFocusOut}
                onpointermove={handlePointerMove}
                onmousedown={handleMouseDown}
                onfocus={handleFocus}
                {@attach track}
                {@attach presence.attach}
                {@attach modalEffects}
                {@attach dismissableLayer(() => ({
                    disableOutsidePointerEvents,
                    onEscapeKeyDown,
                    onPointerDownOutside,
                    onFocusOutside,
                    onInteractOutside,
                    onDismiss,
                }))}
                {@attach focusScope(() => ({ trapped: trapFocus, onMountAutoFocus: handleMountAutoFocus, onUnmountAutoFocus: onCloseAutoFocus }))}
            >
                {@render children?.()}
            </div>
        </div>
    </Portal>
{/if}
