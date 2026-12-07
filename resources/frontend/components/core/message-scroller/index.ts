/**
 * define export
 *
 * Hand-written equivalent of the headless `@shadcn/react` MessageScroller: the controller that owns the
 * scroll behaviour, its DOM geometry, and the public hooks. ui/message-scroller renders the parts.
 */
export type {
    MessageScrollerButtonDirection,
    MessageScrollerCommands,
    MessageScrollerDefaultScrollPosition,
    MessageScrollerOptions,
    MessageScrollerScrollable,
    MessageScrollerScrollAlign,
    MessageScrollerScrollOptions,
    MessageScrollerVisibilityState,
} from './types';

export { getMessageScrollerContext, setMessageScrollerContext } from './context';
export { MessageScrollerController } from './controller.svelte';
export { useMessageScroller, useMessageScrollerScrollable, useMessageScrollerVisibility } from './hooks';
export { DEFAULT_SCROLL_EDGE_THRESHOLD, DEFAULT_SCROLL_MARGIN, DEFAULT_SCROLL_PREVIOUS_ITEM_PEEK } from './types';
