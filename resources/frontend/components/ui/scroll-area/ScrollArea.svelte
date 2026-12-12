<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { Direction } from '@/frontend/components/ui/direction';
    import type { ScrollAreaMetrics, ScrollAreaOrientation, ScrollAreaScrollbarSlot, ScrollAreaType } from '@/frontend/lib/ui/scroll-area/context';

    import { onDestroy } from 'svelte';
    import { useDirection } from '@/frontend/components/ui/direction';
    import { setScrollAreaContext } from '@/frontend/lib/ui/scroll-area/context';

    import ScrollBar from './ScrollBar.svelte';

    /**
     * define types
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'dir'> {
        type?: ScrollAreaType;
        dir?: Direction;
        scrollHideDelay?: number;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { type = 'hover', dir, scrollHideDelay = 600, ref = $bindable(null), class: className, children, onpointerenter, onpointerleave, ...rest }: Props = $props();

    /**
     * define injection
     */
    const directionContext = useDirection();

    /**
     * define variable
     *
     * `enabled` counts mounted ScrollBars per axis: an axis without one keeps `overflow: hidden`, like Radix.
     */
    const direction = $derived(dir ?? directionContext.current);
    const metrics = $state<ScrollAreaMetrics>({ viewportWidth: 0, viewportHeight: 0, scrollWidth: 0, scrollHeight: 0, scrollLeft: 0, scrollTop: 0 });
    const scrollbars = $state<Record<ScrollAreaOrientation, ScrollAreaScrollbarSlot>>({
        horizontal: { element: null, offsetWidth: 0, offsetHeight: 0 },
        vertical: { element: null, offsetWidth: 0, offsetHeight: 0 },
    });
    const enabled = $state<Record<ScrollAreaOrientation, number>>({ horizontal: 0, vertical: 0 });
    const hasCorner = $derived(type !== 'scroll' && !!scrollbars.horizontal.element && !!scrollbars.vertical.element);
    const cornerWidth = $derived(hasCorner ? scrollbars.vertical.offsetWidth : 0);
    const cornerHeight = $derived(hasCorner ? scrollbars.horizontal.offsetHeight : 0);
    const scrollListeners = new Set<() => void>();
    let viewport = $state<HTMLDivElement | null>(null);
    let hovered = $state(false);
    let hideTimer = 0;

    /**
     * define injection
     *
     * Set after the state it exposes; getters keep the props reactive for the parts.
     */
    setScrollAreaContext({
        get type() {
            return type;
        },
        get dir() {
            return direction;
        },
        get scrollHideDelay() {
            return scrollHideDelay;
        },
        get viewport() {
            return viewport;
        },
        get hovered() {
            return hovered;
        },
        metrics,
        scrollbars,
        enableScrollbar(orientation) {
            enabled[orientation] += 1;
            return () => (enabled[orientation] -= 1);
        },
        onScroll(listener) {
            scrollListeners.add(listener);
            return () => scrollListeners.delete(listener);
        },
    });

    onDestroy(() => clearTimeout(hideTimer));

    /**
     * read the viewport sizes the scrollbars are computed from
     */
    function measure() {
        if (!viewport) return;
        metrics.viewportWidth = viewport.offsetWidth;
        metrics.viewportHeight = viewport.offsetHeight;
        metrics.scrollWidth = viewport.scrollWidth;
        metrics.scrollHeight = viewport.scrollHeight;
        metrics.scrollLeft = viewport.scrollLeft;
        metrics.scrollTop = viewport.scrollTop;
    }

    /**
     * re-measure on the next frame whenever the viewport or its content resizes
     */
    const observeSize: Attachment<HTMLElement> = (node) => {
        let frame = 0;
        const observer = new ResizeObserver(() => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(measure);
        });
        observer.observe(node);
        return () => {
            cancelAnimationFrame(frame);
            observer.disconnect();
        };
    };

    /**
     * track the scroll position and tell the scrollbars that listen for scrolling
     */
    function handleScroll() {
        if (!viewport) return;
        metrics.scrollLeft = viewport.scrollLeft;
        metrics.scrollTop = viewport.scrollTop;
        scrollListeners.forEach((listener) => listener());
    }

    /**
     * show "hover" scrollbars while the pointer is over the area
     */
    function handlePointerEnter(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerenter?.(event);
        clearTimeout(hideTimer);
        hovered = true;
    }

    /**
     * hide "hover" scrollbars `scrollHideDelay` ms after the pointer leaves
     */
    function handlePointerLeave(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerleave?.(event);
        hideTimer = window.setTimeout(() => (hovered = false), scrollHideDelay);
    }
</script>

<div
    bind:this={ref}
    dir={direction}
    data-slot="scroll-area"
    class={['ui-scroll-area', className]}
    {...rest}
    style:position="relative"
    style:--radix-scroll-area-corner-width="{cornerWidth}px"
    style:--radix-scroll-area-corner-height="{cornerHeight}px"
    onpointerenter={handlePointerEnter}
    onpointerleave={handlePointerLeave}
>
    <div
        bind:this={viewport}
        data-radix-scroll-area-viewport=""
        data-slot="scroll-area-viewport"
        class="ui-scroll-area-viewport"
        style:overflow-x={enabled.horizontal > 0 ? 'scroll' : 'hidden'}
        style:overflow-y={enabled.vertical > 0 ? 'scroll' : 'hidden'}
        onscroll={handleScroll}
        {@attach observeSize}
    >
        <div style:min-width="100%" style:display="table" {@attach observeSize}>
            {@render children?.()}
        </div>
    </div>
    <ScrollBar />
    {#if hasCorner && cornerWidth && cornerHeight}
        <div
            style:width="{cornerWidth}px"
            style:height="{cornerHeight}px"
            style:position="absolute"
            style:right={direction === 'ltr' ? '0' : undefined}
            style:left={direction === 'rtl' ? '0' : undefined}
            style:bottom="0"
        ></div>
    {/if}
</div>
