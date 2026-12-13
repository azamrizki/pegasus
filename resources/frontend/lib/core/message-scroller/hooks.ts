/**
 * define import
 */
import type {
    MessageScrollerCommands,
    MessageScrollerScrollable,
    MessageScrollerVisibilityState,
} from '@/frontend/types/components/core/message-scroller';

import { onMount } from 'svelte';
import { getMessageScrollerContext } from './context';

/**
 * define export
 *
 * The public hooks of the headless scroller. Call them while a component under MessageScrollerProvider
 * initialises; the returned getters are reactive.
 */

/**
 * the scroll commands: scrollToEnd, scrollToMessage, scrollToStart
 */
export function useMessageScroller(): MessageScrollerCommands {
    const { scrollToEnd, scrollToMessage, scrollToStart } = getMessageScrollerContext();

    return { scrollToEnd, scrollToMessage, scrollToStart };
}

/**
 * which edges the viewport can still scroll toward
 */
export function useMessageScrollerScrollable(): MessageScrollerScrollable {
    const scroller = getMessageScrollerContext();

    return {
        get start() {
            return scroller.scrollable.start;
        },
        get end() {
            return scroller.scrollable.end;
        },
    };
}

/**
 * the visible rows and the current anchored turn; tracking runs only while a component uses this
 */
export function useMessageScrollerVisibility(): Readonly<MessageScrollerVisibilityState> {
    const scroller = getMessageScrollerContext();

    onMount(() => scroller.subscribeVisibility());

    return {
        get currentAnchorId() {
            return scroller.visibility.currentAnchorId;
        },
        get visibleMessageIds() {
            return scroller.visibility.visibleMessageIds;
        },
    };
}
