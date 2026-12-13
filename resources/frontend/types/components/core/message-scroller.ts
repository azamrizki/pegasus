/**
 * define types
 *
 * Hand-written equivalent of the headless `@shadcn/react` MessageScroller that shadcn's message-scroller
 * wraps. Same options, defaults, commands and snapshots.
 */

/** Where a saved transcript opens on the first non-empty render. */
export type MessageScrollerDefaultScrollPosition = 'start' | 'end' | 'last-anchor';

/** Which transcript edge MessageScrollerButton scrolls toward. */
export type MessageScrollerButtonDirection = 'start' | 'end';

/** Viewport alignment for scrollToMessage and programmatic jumps. */
export type MessageScrollerScrollAlign = 'start' | 'center' | 'end' | 'nearest';

/**
 * Internal scroll mode, derived from intent and commands; decides how the viewport reacts to content and
 * resize. following-bottom: autoScroll on, pinned to the latest message. free-scrolling: the reader scrolled
 * away. anchored-to-message: holding a turn at the reading line while it streams. settling-jump: a
 * programmatic jump is animating.
 */
export type MessageScrollerMode = 'following-bottom' | 'free-scrolling' | 'anchored-to-message' | 'settling-jump';

/** Options for scrollToMessage, scrollToEnd and scrollToStart. */
export interface MessageScrollerScrollOptions {
    /** viewport edge or center to align the target to */
    align?: MessageScrollerScrollAlign;
    /** native scroll behavior */
    behavior?: ScrollBehavior;
    /** margin on the aligned edge, in pixels; defaults to the provider scrollMargin */
    scrollMargin?: number;
}

/** Which edges the viewport can still scroll toward. */
export interface MessageScrollerScrollable {
    start: boolean;
    end: boolean;
}

/** Visibility snapshot from useMessageScrollerVisibility. */
export interface MessageScrollerVisibilityState {
    /** the anchored turn the reader is in; stays set after the anchor scrolls above the viewport */
    currentAnchorId: string | null;
    /** messageId values intersecting the viewport, in document order */
    visibleMessageIds: string[];
}

/** Provider options. */
export interface MessageScrollerOptions {
    /** follow new content at the bottom while the viewport is already at the end */
    autoScroll: boolean;
    /** opening position on the first non-empty render, applied once */
    defaultScrollPosition: MessageScrollerDefaultScrollPosition;
    /** distance from an edge that still counts as at-top/at-bottom */
    scrollEdgeThreshold: number;
    /** extra top margin for a newly anchored row, added to scrollMargin */
    scrollPreviousItemPeek: number;
    /** default margin on the aligned edge for commands and visibility */
    scrollMargin: number;
}

/** The commands useMessageScroller returns. */
export interface MessageScrollerCommands {
    scrollToEnd: (options?: MessageScrollerScrollOptions) => boolean;
    scrollToMessage: (messageId: string, options?: MessageScrollerScrollOptions) => boolean;
    scrollToStart: (options?: MessageScrollerScrollOptions) => boolean;
}

/**
 * define variable
 */

/** sub-pixel tolerance so edge detection does not flicker across engines that round scrollTop differently */
export const DEFAULT_SCROLL_EDGE_THRESHOLD = 8;

/** pixels of the previous item kept visible above a newly anchored row */
export const DEFAULT_SCROLL_PREVIOUS_ITEM_PEEK = 64;

/** default scrollMargin for scrollToMessage and programmatic targets */
export const DEFAULT_SCROLL_MARGIN = 0;

/** two fractional scrollTop values within this range are equal (zoom and HiDPI rounding drift) */
export const SCROLL_POSITION_EPSILON = 0.5;

/** how long (ms) data-autoscrolling stays set during a programmatic smooth scroll */
export const AUTOSCROLLING_CLEAR_DELAY = 180;

/** viewport keys that count as deliberate scroll intent and release follow-bottom */
export const USER_SCROLL_KEYS = new Set(['ArrowDown', 'ArrowUp', 'End', 'Home', 'PageDown', 'PageUp', ' ']);

export const EMPTY_MESSAGE_SCROLLER_SCROLLABLE: MessageScrollerScrollable = { start: false, end: false };

export const EMPTY_MESSAGE_SCROLLER_VISIBILITY_STATE: MessageScrollerVisibilityState = {
    currentAnchorId: null,
    visibleMessageIds: [],
};
