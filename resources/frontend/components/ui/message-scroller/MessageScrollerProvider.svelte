<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { MessageScrollerDefaultScrollPosition } from '@/frontend/components/core/message-scroller';

    import {
        DEFAULT_SCROLL_EDGE_THRESHOLD,
        DEFAULT_SCROLL_MARGIN,
        DEFAULT_SCROLL_PREVIOUS_ITEM_PEEK,
        MessageScrollerController,
        setMessageScrollerContext,
    } from '@/frontend/components/core/message-scroller';

    /**
     * define types
     *
     * Headless: owns the scroll behaviour and state, renders no DOM.
     */
    interface Props {
        /** follow new content at the bottom while the viewport is already at the end */
        autoScroll?: boolean;
        /** opening position on the first non-empty render, applied once */
        defaultScrollPosition?: MessageScrollerDefaultScrollPosition;
        /** distance from an edge that still counts as at-top/at-bottom */
        scrollEdgeThreshold?: number;
        /** extra top margin for a newly anchored row, added to scrollMargin */
        scrollPreviousItemPeek?: number;
        /** default margin on the aligned edge for commands and visibility */
        scrollMargin?: number;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        autoScroll = false,
        defaultScrollPosition = 'end',
        scrollEdgeThreshold = DEFAULT_SCROLL_EDGE_THRESHOLD,
        scrollPreviousItemPeek = DEFAULT_SCROLL_PREVIOUS_ITEM_PEEK,
        scrollMargin = DEFAULT_SCROLL_MARGIN,
        children,
    }: Props = $props();

    /**
     * define initialization
     */
    const scroller = new MessageScrollerController(() => ({ autoScroll, defaultScrollPosition, scrollEdgeThreshold, scrollPreviousItemPeek, scrollMargin }));

    /**
     * define injection
     */
    setMessageScrollerContext(scroller);

    /**
     * define effect
     *
     * The port of the headless provider's layout effects: (re)apply the opening position and the follow state
     * when autoScroll or defaultScrollPosition change. It moves the DOM and publishes the scroll snapshot, so
     * it can't be a $derived.
     */
    $effect(() => scroller.sync(autoScroll, defaultScrollPosition));
    $effect(() => scroller.destroy);
</script>

{@render children?.()}
