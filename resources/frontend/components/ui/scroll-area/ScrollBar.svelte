<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';
    import type { ScrollAreaOrientation } from '@/frontend/lib/ui/scroll-area/context';

    import { onDestroy, untrack } from 'svelte';
    import { getScrollAreaContext } from '@/frontend/lib/ui/scroll-area/context';

    /**
     * define types
     */
    type ScrollState = 'hidden' | 'scrolling' | 'interacting' | 'idle';
    type ScrollEvent = 'SCROLL' | 'SCROLL_END' | 'POINTER_ENTER' | 'POINTER_LEAVE' | 'HIDE';

    interface Props extends HTMLAttributes<HTMLDivElement> {
        orientation?: ScrollAreaOrientation;
    }

    /**
     * define props
     */
    let { orientation = 'vertical', class: className, onpointerdown, onpointermove, onpointerup, onpointerenter, onpointerleave, onwheel, ...rest }: Props = $props();

    /**
     * define injection
     *
     * Registering the axis turns native scrolling on for it, even while the bar itself is hidden.
     */
    const context = getScrollAreaContext();
    const axis = untrack(() => orientation);
    const slot = context.scrollbars[axis];
    const disableScrollbar = context.enableScrollbar(axis);
    const stopListening = context.onScroll(handleViewportScroll);

    /**
     * define variable
     *
     * `scrollState` is Radix's state machine for type="scroll"; the other types derive visibility directly.
     */
    const SCROLL_MACHINE: Record<ScrollState, Partial<Record<ScrollEvent, ScrollState>>> = {
        hidden: { SCROLL: 'scrolling' },
        scrolling: { SCROLL_END: 'idle', POINTER_ENTER: 'interacting' },
        interacting: { SCROLL: 'interacting', POINTER_LEAVE: 'idle' },
        idle: { HIDE: 'hidden', SCROLL: 'scrolling', POINTER_ENTER: 'interacting' },
    };

    let scrollState = $state<ScrollState>('hidden');
    let scrollbarWidth = $state(0);
    let scrollbarHeight = $state(0);
    const isHorizontal = $derived(axis === 'horizontal');
    const metrics = context.metrics;
    const hasOverflow = $derived(isHorizontal ? metrics.viewportWidth < metrics.scrollWidth : metrics.viewportHeight < metrics.scrollHeight);
    const present = $derived.by(() => {
        if (context.type === 'always') return true;
        if (context.type === 'scroll') return scrollState !== 'hidden';
        if (context.type === 'auto') return hasOverflow;
        return context.hovered && hasOverflow;
    });
    const dataState = $derived.by(() => {
        if (context.type === 'always') return 'visible';
        if (context.type === 'scroll') return scrollState === 'hidden' ? 'hidden' : 'visible';
        if (context.type === 'auto') return hasOverflow ? 'visible' : 'hidden';
        return context.hovered ? 'visible' : 'hidden';
    });
    const padding = $derived.by(() => {
        if (!slot.element) return { start: 0, end: 0 };
        const style = getComputedStyle(slot.element);
        return isHorizontal ? { start: toInt(style.paddingLeft), end: toInt(style.paddingRight) } : { start: toInt(style.paddingTop), end: toInt(style.paddingBottom) };
    });
    const sizes = $derived({
        content: isHorizontal ? metrics.scrollWidth : metrics.scrollHeight,
        viewport: isHorizontal ? metrics.viewportWidth : metrics.viewportHeight,
        scrollbar: isHorizontal ? scrollbarWidth : scrollbarHeight,
    });
    const thumbRatio = $derived(getThumbRatio(sizes.viewport, sizes.content));
    const hasThumb = $derived(thumbRatio > 0 && thumbRatio < 1);
    const thumbSize = $derived(Math.max((sizes.scrollbar - padding.start - padding.end) * thumbRatio, 18));
    const thumbOffset = $derived(getThumbOffsetFromScroll(isHorizontal ? metrics.scrollLeft : metrics.scrollTop));
    let rect: DOMRect | null = null;
    let pointerOffset = 0;
    let prevUserSelect = '';
    let prevScrollPos = 0;
    let hideTimer = 0;
    let scrollEndTimer = 0;

    onDestroy(() => {
        disableScrollbar();
        stopListening();
        clearTimeout(hideTimer);
        clearTimeout(scrollEndTimer);
    });

    /**
     * parse a computed padding value
     */
    function toInt(input: string) {
        return input ? parseInt(input, 10) : 0;
    }

    /**
     * clamp a number into [lower, upper]
     */
    function clamp(input: number, lower: number, upper: number) {
        return Math.min(upper, Math.max(lower, input));
    }

    /**
     * map a value from one range onto another
     */
    function linearScale(input: [number, number], output: [number, number]) {
        return (current: number) => {
            if (input[0] === input[1] || output[0] === output[1]) return output[0];
            const ratio = (output[1] - output[0]) / (input[1] - input[0]);
            return output[0] + ratio * (current - input[0]);
        };
    }

    /**
     * visible share of the content, 0 when nothing is measured yet
     */
    function getThumbRatio(viewportSize: number, contentSize: number) {
        const ratio = viewportSize / contentSize;
        return isNaN(ratio) ? 0 : ratio;
    }

    /**
     * thumb offset along the track for a scroll position (negative positions in RTL)
     */
    function getThumbOffsetFromScroll(scrollPos: number) {
        const maxScrollPos = sizes.content - sizes.viewport;
        const maxThumbPos = sizes.scrollbar - padding.start - padding.end - thumbSize;
        const range: [number, number] = isHorizontal && context.dir === 'rtl' ? [maxScrollPos * -1, 0] : [0, maxScrollPos];
        return linearScale([0, maxScrollPos], [0, maxThumbPos])(clamp(scrollPos, range[0], range[1]));
    }

    /**
     * scroll position for a pointer position on the track, keeping the grabbed point of the thumb under the pointer
     */
    function getScrollPositionFromPointer(pointerPos: number) {
        const offset = pointerOffset || thumbSize / 2;
        const minPointerPos = padding.start + offset;
        const maxPointerPos = sizes.scrollbar - padding.end - (thumbSize - offset);
        const maxScrollPos = sizes.content - sizes.viewport;
        const range: [number, number] = isHorizontal && context.dir === 'rtl' ? [maxScrollPos * -1, 0] : [0, maxScrollPos];
        return linearScale([minPointerPos, maxPointerPos], range)(pointerPos);
    }

    /**
     * advance the type="scroll" state machine; "idle" hides after `scrollHideDelay`
     */
    function send(event: ScrollEvent) {
        const next = SCROLL_MACHINE[scrollState][event];
        if (!next) return;
        scrollState = next;
        clearTimeout(hideTimer);
        if (next === 'idle') hideTimer = window.setTimeout(() => send('HIDE'), context.scrollHideDelay);
    }

    /**
     * a scroll along this bar's axis shows a type="scroll" bar until 100 ms after scrolling stops
     */
    function handleViewportScroll() {
        if (context.type !== 'scroll') return;
        const scrollPos = isHorizontal ? metrics.scrollLeft : metrics.scrollTop;
        if (scrollPos !== prevScrollPos) {
            send('SCROLL');
            clearTimeout(scrollEndTimer);
            scrollEndTimer = window.setTimeout(() => send('SCROLL_END'), 100);
        }
        prevScrollPos = scrollPos;
    }

    /**
     * scroll the viewport to follow the pointer while it drags on the bar
     */
    function handleDragScroll(event: PointerEvent) {
        if (!rect || !context.viewport) return;
        const scrollPos = getScrollPositionFromPointer(isHorizontal ? event.clientX - rect.left : event.clientY - rect.top);
        if (isHorizontal) context.viewport.scrollLeft = scrollPos;
        else context.viewport.scrollTop = scrollPos;
    }

    /**
     * start a drag: a press on the track jumps there (thumb centred), a press on the thumb keeps its grab point
     */
    function handlePointerDown(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerdown?.(event);
        if (event.defaultPrevented || event.button !== 0) return;
        (event.target as HTMLElement).setPointerCapture(event.pointerId);
        rect = event.currentTarget.getBoundingClientRect();
        prevUserSelect = document.body.style.webkitUserSelect;
        document.body.style.webkitUserSelect = 'none';
        if (context.viewport) context.viewport.style.scrollBehavior = 'auto';
        handleDragScroll(event);
    }

    /**
     * keep scrolling while the pointer is captured
     */
    function handlePointerMove(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointermove?.(event);
        if (!event.defaultPrevented) handleDragScroll(event);
    }

    /**
     * end the drag, forget the thumb grab point and restore text selection and smooth scrolling
     */
    function handlePointerUp(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        pointerOffset = 0;
        onpointerup?.(event);
        if (event.defaultPrevented) return;
        const target = event.target as HTMLElement;
        if (target.hasPointerCapture(event.pointerId)) target.releasePointerCapture(event.pointerId);
        document.body.style.webkitUserSelect = prevUserSelect;
        if (context.viewport) context.viewport.style.scrollBehavior = '';
        rect = null;
    }

    /**
     * the wheel over the bar scrolls the viewport; the page only scrolls once the viewport hits an end
     */
    function handleWheel(event: WheelEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onwheel?.(event);
        if (event.defaultPrevented || !context.viewport) return;
        const maxScrollPos = sizes.content - sizes.viewport;
        const scrollPos = isHorizontal ? context.viewport.scrollLeft + event.deltaX : context.viewport.scrollTop + event.deltaY;
        if (isHorizontal) context.viewport.scrollLeft = scrollPos;
        else context.viewport.scrollTop = scrollPos;
        if (scrollPos > 0 && scrollPos < maxScrollPos) event.preventDefault();
    }

    /**
     * remember where on the thumb the pointer grabbed it (runs before the bar's pointerdown)
     */
    function handleThumbPointerDown(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        const thumbRect = (event.target as HTMLElement).getBoundingClientRect();
        pointerOffset = isHorizontal ? event.clientX - thumbRect.left : event.clientY - thumbRect.top;
    }

    /**
     * pointer enter on a type="scroll" bar keeps it visible
     */
    function handlePointerEnter(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerenter?.(event);
        if (context.type === 'scroll') send('POINTER_ENTER');
    }

    /**
     * pointer leave on a type="scroll" bar lets it hide again
     */
    function handlePointerLeave(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerleave?.(event);
        if (context.type === 'scroll') send('POINTER_LEAVE');
    }
</script>

{#if present}
    <div
        bind:this={slot.element}
        bind:clientWidth={scrollbarWidth}
        bind:clientHeight={scrollbarHeight}
        bind:offsetWidth={slot.offsetWidth}
        bind:offsetHeight={slot.offsetHeight}
        data-state={dataState}
        data-orientation={axis}
        data-slot="scroll-area-scrollbar"
        class={['ui-scroll-area-scrollbar', className]}
        {...rest}
        style:position="absolute"
        style:top={isHorizontal ? undefined : '0'}
        style:bottom={isHorizontal ? '0' : 'var(--radix-scroll-area-corner-height)'}
        style:left={isHorizontal ? (context.dir === 'rtl' ? 'var(--radix-scroll-area-corner-width)' : '0') : context.dir === 'rtl' ? '0' : undefined}
        style:right={isHorizontal ? (context.dir === 'ltr' ? 'var(--radix-scroll-area-corner-width)' : '0') : context.dir === 'ltr' ? '0' : undefined}
        style:--radix-scroll-area-thumb-width={isHorizontal ? `${thumbSize}px` : undefined}
        style:--radix-scroll-area-thumb-height={isHorizontal ? undefined : `${thumbSize}px`}
        onpointerdown={handlePointerDown}
        onpointermove={handlePointerMove}
        onpointerup={handlePointerUp}
        onpointerenter={handlePointerEnter}
        onpointerleave={handlePointerLeave}
        onwheel={handleWheel}
    >
        {#if hasThumb}
            <div
                data-state="visible"
                data-slot="scroll-area-thumb"
                class="ui-scroll-area-thumb"
                style:width="var(--radix-scroll-area-thumb-width)"
                style:height="var(--radix-scroll-area-thumb-height)"
                style:transform={isHorizontal ? `translate3d(${thumbOffset}px, 0, 0)` : `translate3d(0, ${thumbOffset}px, 0)`}
                onpointerdowncapture={handleThumbPointerDown}
            ></div>
        {/if}
    </div>
{/if}
