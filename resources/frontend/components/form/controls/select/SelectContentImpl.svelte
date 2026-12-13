<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import type { Align, Side } from '@/frontend/lib/core/composables/usePopper.svelte';
    import type { Presence } from '@/frontend/lib/core/composables/usePresence.svelte';
    import type { SelectItemRecord } from '@/frontend/lib/form/controls/select/context';
    import type { SelectPosition } from '@/frontend/types/components/form/controls/select';

    import { onMount, untrack } from 'svelte';
    import { dismissableLayer } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import { focusScope, useFocusGuards } from '@/frontend/lib/core/composables/useFocusScope.svelte';
    import { composeEventHandlers } from '@/frontend/lib/core/composables/useMenu.svelte';
    import { hideOthers, lockScroll } from '@/frontend/lib/core/composables/useScrollLock';

    import { getSelectContext, setSelectContentContext } from '@/frontend/lib/form/controls/select/context';
    import { createTypeahead, findNextItem } from '@/frontend/lib/form/controls/select/typeahead';

    /**
     * define types
     *
     * Radix's SelectContentImpl with its two positions: SelectItemAlignedPosition (the selected item sits
     * over the trigger) and SelectPopperPosition (below the trigger, through the shared Popper).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        position: SelectPosition;
        presence: Presence;
        side?: Side;
        sideOffset?: number;
        align?: Align;
        alignOffset?: number;
        avoidCollisions?: boolean;
        collisionPadding?: number | Partial<Record<Side, number>>;
        sticky?: 'partial' | 'always';
        hideWhenDetached?: boolean;
        onCloseAutoFocus?: (event: Event) => void;
        onEscapeKeyDown?: (event: KeyboardEvent) => void;
        onPointerDownOutside?: (event: PointerDownOutsideEvent) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        position,
        presence,
        side = 'bottom',
        sideOffset = 0,
        align = 'start',
        alignOffset = 0,
        avoidCollisions = true,
        collisionPadding = 10,
        sticky = 'partial',
        hideWhenDetached = false,
        onCloseAutoFocus,
        onEscapeKeyDown,
        onPointerDownOutside,
        ref = $bindable(null),
        style: consumerStyle,
        onkeydown,
        oncontextmenu,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const select = getSelectContext();

    /**
     * define initialization
     */
    onMount(() => useFocusGuards());

    /**
     * define variable
     *
     * Radix keeps the content CONTENT_MARGIN px away from the viewport edges in both positions.
     */
    const CONTENT_MARGIN = 10;
    const popperStyle = [
        'display: flex',
        'flex-direction: column',
        'outline: none',
        'box-sizing: border-box',
        '--radix-select-content-transform-origin: var(--radix-popper-transform-origin)',
        '--radix-select-content-available-width: var(--radix-popper-available-width)',
        '--radix-select-content-available-height: var(--radix-popper-available-height)',
        '--radix-select-trigger-width: var(--radix-popper-anchor-width)',
        '--radix-select-trigger-height: var(--radix-popper-anchor-height)',
    ].join('; ');
    const itemAlignedStyle = 'box-sizing: border-box; max-height: 100%; display: flex; flex-direction: column; outline: none';

    let content = $state.raw<HTMLDivElement | null>(null);
    let viewport = $state.raw<HTMLElement | null>(null);
    let wrapper = $state.raw<HTMLDivElement | null>(null);
    let itemAlignedPositioned = $state(false);
    let shouldExpandOnScroll = false;
    let shouldReposition = true;
    const scrollButtons = new Set<() => void>();

    const isPositioned = $derived(position === 'popper' ? select.popper.isPositioned : itemAlignedPositioned);
    const selectedItem = $derived(pickSelectedItem(select.items, select.value));
    const baseStyle = $derived(position === 'popper' ? popperStyle : itemAlignedStyle);

    /** typeahead in the open list moves focus to the next matching item */
    const typeahead = createTypeahead((search) => {
        const enabledItems = select.items.filter((item) => !item.disabled);
        const currentItem = enabledItems.find((item) => item.node === document.activeElement);
        const nextItem = findNextItem(enabledItems, search, currentItem);
        if (nextItem) setTimeout(() => nextItem.node.focus());
    });

    /**
     * define injection
     */
    setSelectContentContext({
        mounted: true,
        get position() {
            return position;
        },
        get content() {
            return content;
        },
        get viewport() {
            return viewport;
        },
        get selectedItem() {
            return selectedItem;
        },
        get isPositioned() {
            return isPositioned;
        },
        get search() {
            return typeahead.search;
        },
        get contentWrapper() {
            return position === 'item-aligned' ? wrapper : null;
        },
        get shouldExpandOnScroll() {
            return shouldExpandOnScroll;
        },
        setViewport: (node) => (viewport = node),
        registerScrollButton: (update) => {
            scrollButtons.add(update);
            return () => scrollButtons.delete(update);
        },
        onScrollButtonChange: (node) => {
            if (position !== 'item-aligned' || !node || !shouldReposition) return;
            positionItemAligned(true);
            focusSelectedItem();
            shouldReposition = false;
        },
        onItemLeave: () => content?.focus(),
    });

    /**
     * define effect
     *
     * Item-aligned positioning measures the rendered items, so it runs after they mount (Radix's layout
     * effect) and again when one of the measured nodes changes while open.
     */
    $effect(() => {
        if (position !== 'item-aligned') return;
        void [select.trigger, select.valueNode, wrapper, content, viewport, selectedItem, selectedItem?.textNode, select.dir];
        if (select.open || !untrack(() => itemAlignedPositioned)) untrack(positionItemAligned);
    });

    /**
     * Once placed, the scroll buttons check the viewport's scroll position before the selected item takes
     * focus (Radix's layout effects run before its focus effect), so a button that the initial focus scrolls
     * away from still mounts and triggers the one repositioning pass.
     */
    $effect(() => {
        if (!isPositioned || !viewport) return;
        untrack(() => scrollButtons.forEach((update) => update()));
    });

    /**
     * once placed, focus goes to the selected item (or the content)
     */
    $effect(() => {
        if (!isPositioned || !select.open) return;
        void selectedItem;
        untrack(focusSelectedItem);
    });

    /**
     * Radix's SelectContentImpl rule for the item to place and focus first: the selected one, else the
     * first enabled one, else the first one, applied in document order
     */
    function pickSelectedItem(items: SelectItemRecord[], value: string | undefined): SelectItemRecord | undefined {
        let picked: SelectItemRecord | undefined;
        let firstValidFound = false;
        items.forEach((item, index) => {
            const isFirstValidItem = !firstValidFound && !item.disabled;
            const isSelectedItem = value !== undefined && value === item.value;
            if (isSelectedItem || isFirstValidItem) {
                picked = item;
                if (isFirstValidItem) firstValidFound = true;
            } else if (index === 0) {
                picked = item;
            }
        });
        return picked;
    }

    /**
     * focus the first candidate that takes focus, scrolling it into view (the first and last items scroll
     * the viewport to its padded edges)
     */
    function focusFirst(candidates: (HTMLElement | null | undefined)[]) {
        const items = select.items;
        const firstItem = items[0]?.node;
        const lastItem = items.at(-1)?.node;
        const previouslyFocused = document.activeElement;
        for (const candidate of candidates) {
            if (candidate === previouslyFocused) return;
            candidate?.scrollIntoView({ block: 'nearest' });
            if (candidate === firstItem && viewport) viewport.scrollTop = 0;
            if (candidate === lastItem && viewport) viewport.scrollTop = viewport.scrollHeight;
            candidate?.focus();
            if (document.activeElement !== previouslyFocused) return;
        }
    }

    /**
     * focus the selected item, or the content when there is none
     */
    function focusSelectedItem() {
        focusFirst([selectedItem?.node, content]);
    }

    /**
     * Radix's SelectItemAlignedPosition: line the selected item text up with the trigger's value, keep
     * CONTENT_MARGIN from the viewport edges, and scroll the viewport when the item can't sit over the trigger.
     * In the pass a mounting scroll button triggers, Radix never sees the selected item as the first or last
     * one (it has just taken focus, and React re-attaches its ref after the button's), so that pass leaves
     * out the viewport padding the first/last item would add: `fromScrollButton` reproduces it.
     */
    function positionItemAligned(fromScrollButton = false) {
        const trigger = select.trigger;
        const valueNode = select.valueNode;
        const item = selectedItem?.node;
        const itemText = selectedItem?.textNode;
        if (!trigger || !valueNode || !wrapper || !content || !viewport || !item || !itemText) return;
        wrapper.style.zIndex = getComputedStyle(content).zIndex;
        const triggerRect = trigger.getBoundingClientRect();

        /** horizontal */
        const contentRect = content.getBoundingClientRect();
        const valueNodeRect = valueNode.getBoundingClientRect();
        const itemTextRect = itemText.getBoundingClientRect();
        if (select.dir !== 'rtl') {
            const itemTextOffset = itemTextRect.left - contentRect.left;
            const left = valueNodeRect.left - itemTextOffset;
            const leftDelta = triggerRect.left - left;
            const minContentWidth = triggerRect.width + leftDelta;
            const contentWidth = Math.max(minContentWidth, contentRect.width);
            const rightEdge = window.innerWidth - CONTENT_MARGIN;
            const clampedLeft = clamp(left, CONTENT_MARGIN, Math.max(CONTENT_MARGIN, rightEdge - contentWidth));
            wrapper.style.minWidth = minContentWidth + 'px';
            wrapper.style.left = clampedLeft + 'px';
        } else {
            const itemTextOffset = contentRect.right - itemTextRect.right;
            const right = window.innerWidth - valueNodeRect.right - itemTextOffset;
            const rightDelta = window.innerWidth - triggerRect.right - right;
            const minContentWidth = triggerRect.width + rightDelta;
            const contentWidth = Math.max(minContentWidth, contentRect.width);
            const leftEdge = window.innerWidth - CONTENT_MARGIN;
            const clampedRight = clamp(right, CONTENT_MARGIN, Math.max(CONTENT_MARGIN, leftEdge - contentWidth));
            wrapper.style.minWidth = minContentWidth + 'px';
            wrapper.style.right = clampedRight + 'px';
        }

        /** vertical */
        const items = select.items;
        const availableHeight = window.innerHeight - CONTENT_MARGIN * 2;
        const itemsHeight = viewport.scrollHeight;
        const contentStyles = getComputedStyle(content);
        const contentBorderTopWidth = parseInt(contentStyles.borderTopWidth, 10);
        const contentPaddingTop = parseInt(contentStyles.paddingTop, 10);
        const contentBorderBottomWidth = parseInt(contentStyles.borderBottomWidth, 10);
        const contentPaddingBottom = parseInt(contentStyles.paddingBottom, 10);
        const fullContentHeight =
            contentBorderTopWidth + contentPaddingTop + itemsHeight + contentPaddingBottom + contentBorderBottomWidth;
        const minContentHeight = Math.min(item.offsetHeight * 5, fullContentHeight);
        const viewportStyles = getComputedStyle(viewport);
        const viewportPaddingTop = parseInt(viewportStyles.paddingTop, 10);
        const viewportPaddingBottom = parseInt(viewportStyles.paddingBottom, 10);

        const topEdgeToTriggerMiddle = triggerRect.top + triggerRect.height / 2 - CONTENT_MARGIN;
        const triggerMiddleToBottomEdge = availableHeight - topEdgeToTriggerMiddle;
        const selectedItemHalfHeight = item.offsetHeight / 2;
        const itemOffsetMiddle = item.offsetTop + selectedItemHalfHeight;
        const contentTopToItemMiddle = contentBorderTopWidth + contentPaddingTop + itemOffsetMiddle;
        const itemMiddleToContentBottom = fullContentHeight - contentTopToItemMiddle;
        const willAlignWithoutTopOverflow = contentTopToItemMiddle <= topEdgeToTriggerMiddle;

        if (willAlignWithoutTopOverflow) {
            const isLastItem = !fromScrollButton && items.length > 0 && item === items[items.length - 1].node;
            wrapper.style.bottom = '0px';
            const viewportOffsetBottom = content.clientHeight - viewport.offsetTop - viewport.offsetHeight;
            const clampedTriggerMiddleToBottomEdge = Math.max(
                triggerMiddleToBottomEdge,
                selectedItemHalfHeight +
                    (isLastItem ? viewportPaddingBottom : 0) +
                    viewportOffsetBottom +
                    contentBorderBottomWidth,
            );
            wrapper.style.height = contentTopToItemMiddle + clampedTriggerMiddleToBottomEdge + 'px';
        } else {
            const isFirstItem = !fromScrollButton && items.length > 0 && item === items[0].node;
            wrapper.style.top = '0px';
            const clampedTopEdgeToTriggerMiddle = Math.max(
                topEdgeToTriggerMiddle,
                contentBorderTopWidth + viewport.offsetTop + (isFirstItem ? viewportPaddingTop : 0) + selectedItemHalfHeight,
            );
            wrapper.style.height = clampedTopEdgeToTriggerMiddle + itemMiddleToContentBottom + 'px';
            viewport.scrollTop = contentTopToItemMiddle - topEdgeToTriggerMiddle + viewport.offsetTop;
        }

        wrapper.style.margin = `${CONTENT_MARGIN}px 0`;
        wrapper.style.minHeight = minContentHeight + 'px';
        wrapper.style.maxHeight = availableHeight + 'px';

        itemAlignedPositioned = true;
        /** the initial scroll adjustment must not count as a user scroll that expands the content */
        requestAnimationFrame(() => (shouldExpandOnScroll = true));
    }

    /**
     * clamp a number between min and max (Radix's @radix-ui/number)
     */
    function clamp(value: number, min: number, max: number): number {
        return Math.min(max, Math.max(min, value));
    }

    /**
     * close the list
     */
    function close() {
        select.setOpen(false);
    }

    /**
     * the item-aligned wrapper the content is placed with
     */
    function trackWrapper(node: HTMLDivElement) {
        wrapper = node;
        return () => {
            if (wrapper === node) wrapper = null;
        };
    }

    /**
     * Register the content. When it opened from a trigger pointerdown, the pointerup that follows doesn't
     * select an item unless the pointer moved more than 10px, and closes the list when it lands outside.
     */
    function track(node: HTMLDivElement) {
        content = node;
        let pointerMoveDelta = { x: 0, y: 0 };
        const handlePointerMove = (event: PointerEvent) => {
            pointerMoveDelta = {
                x: Math.abs(Math.round(event.pageX) - (select.triggerPointerDownPos?.x ?? 0)),
                y: Math.abs(Math.round(event.pageY) - (select.triggerPointerDownPos?.y ?? 0)),
            };
        };
        const handlePointerUp = (event: PointerEvent) => {
            if (pointerMoveDelta.x <= 10 && pointerMoveDelta.y <= 10) event.preventDefault();
            else if (!event.composedPath().includes(node)) close();
            document.removeEventListener('pointermove', handlePointerMove);
            select.triggerPointerDownPos = null;
        };
        if (select.triggerPointerDownPos !== null) {
            document.addEventListener('pointermove', handlePointerMove);
            document.addEventListener('pointerup', handlePointerUp, { capture: true, once: true });
        }
        return () => {
            document.removeEventListener('pointermove', handlePointerMove);
            document.removeEventListener('pointerup', handlePointerUp, { capture: true });
            typeahead.reset();
            if (content === node) content = null;
        };
    }

    /**
     * page scroll is locked and the rest of the page hidden from assistive technology while mounted
     */
    function modalEffects(node: HTMLElement) {
        const unlock = lockScroll();
        const reveal = hideOthers([node]);
        return () => {
            unlock();
            reveal();
        };
    }

    /**
     * give focus back to the trigger, unless the consumer prevented it
     */
    function handleCloseAutoFocus(event: Event) {
        composeEventHandlers(onCloseAutoFocus, (inner: Event) => {
            select.trigger?.focus({ preventScroll: true });
            inner.preventDefault();
        })(event);
    }

    /**
     * Tab is blocked, characters type ahead, arrows and Home/End move focus between enabled items
     */
    function handleKeyDown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented) return;
        const isModifierKey = event.ctrlKey || event.altKey || event.metaKey;
        if (event.key === 'Tab') event.preventDefault();
        if (!isModifierKey && event.key.length === 1) typeahead.handle(event.key);
        if (['ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) {
            let candidates = select.items.filter((item) => !item.disabled).map((item) => item.node);
            if (['ArrowUp', 'End'].includes(event.key)) candidates = candidates.slice().reverse();
            if (['ArrowUp', 'ArrowDown'].includes(event.key)) {
                const currentIndex = candidates.indexOf(event.target as HTMLElement);
                candidates = candidates.slice(currentIndex + 1);
            }
            setTimeout(() => focusFirst(candidates));
            event.preventDefault();
        }
    }

    /**
     * no context menu on the list
     */
    function handleContextMenu(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        oncontextmenu?.(event);
        event.preventDefault();
    }
</script>

<svelte:window onblur={close} onresize={close} />

{#snippet listbox()}
    <div
        bind:this={ref}
        role="listbox"
        id={select.contentId}
        data-state={select.open ? 'open' : 'closed'}
        dir={select.dir}
        tabindex="-1"
        data-side={position === 'popper' ? select.popper.placedSide : undefined}
        data-align={position === 'popper' ? select.popper.placedAlign : undefined}
        {...rest}
        style="{baseStyle}{consumerStyle ? `; ${consumerStyle}` : ''}"
        style:animation={position === 'popper' && !select.popper.isPositioned ? 'none' : undefined}
        onkeydown={handleKeyDown}
        oncontextmenu={handleContextMenu}
        {@attach track}
        {@attach presence.attach}
        {@attach modalEffects}
        {@attach dismissableLayer(() => ({
            disableOutsidePointerEvents: true,
            onEscapeKeyDown,
            onPointerDownOutside,
            onFocusOutside: (event) => event.preventDefault(),
            onDismiss: close,
        }))}
        {@attach focusScope(() => ({
            trapped: select.open,
            onMountAutoFocus: (event) => event.preventDefault(),
            onUnmountAutoFocus: handleCloseAutoFocus,
        }))}
    >
        {@render children?.()}
    </div>
{/snippet}

{#if position === 'popper'}
    <div
        data-radix-popper-content-wrapper=""
        dir={select.dir}
        style={select.popper.wrapperStyle}
        {@attach select.popper.floating(() => ({ side, sideOffset, align, alignOffset, avoidCollisions, collisionPadding, sticky, hideWhenDetached }))}
    >
        {@render listbox()}
    </div>
{:else}
    <div style="display: flex; flex-direction: column; position: fixed;" {@attach trackWrapper}>
        {@render listbox()}
    </div>
{/if}
