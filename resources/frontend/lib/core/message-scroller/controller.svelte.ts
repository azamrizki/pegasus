/**
 * define import
 */
import type {
    MessageScrollerDefaultScrollPosition,
    MessageScrollerMode,
    MessageScrollerOptions,
    MessageScrollerScrollable,
    MessageScrollerScrollOptions,
    MessageScrollerVisibilityState,
} from '@/frontend/types/components/core/message-scroller';

import { untrack } from 'svelte';
import {
    getContentBottom,
    getElementScrollTop,
    getElementTop,
    getElementViewportTop,
    getFirstVisibleMessageItem,
    getFlexGap,
    getLastScrollAnchor,
    getMaxScrollTop,
    getMessageScrollerItems,
    getMessageScrollerScrollable,
    getMessageScrollerVisibilityState,
    getNewScrollAnchor,
    getTailSpacerHeight,
    getUnanchoredScrollAnchor,
    hasMultipleNewScrollAnchors,
} from './geometry';
import {
    AUTOSCROLLING_CLEAR_DELAY,
    EMPTY_MESSAGE_SCROLLER_SCROLLABLE,
    EMPTY_MESSAGE_SCROLLER_VISIBILITY_STATE,
    SCROLL_POSITION_EPSILON,
    USER_SCROLL_KEYS,
} from '@/frontend/types/components/core/message-scroller';

/**
 * define types
 */
interface PrependAnchor {
    element: HTMLElement;
    viewportTop: number;
}

interface PendingScrollToMessage {
    messageId: string;
    options?: MessageScrollerScrollOptions;
}

/**
 * define export
 *
 * Hand-written port of @shadcn/react's MessageScroller controller (the refs bag, the scroll commands and
 * the orchestrator in one class). The DOM parts hand their elements over through attachments; the
 * snapshots the template reads (`scrollable`, `visibility`, `pendingDefaultScroll`) are reactive, the
 * rest is plain mutable state like React's refs. State and visibility commits are coalesced on a frame.
 */
export class MessageScrollerController {
    /** which edges can still be scrolled toward; drives MessageScrollerButton and useMessageScrollerScrollable */
    scrollable: MessageScrollerScrollable = $state.raw(EMPTY_MESSAGE_SCROLLER_SCROLLABLE);
    /** visible rows and current anchor; only tracked while useMessageScrollerVisibility has subscribers */
    visibility: MessageScrollerVisibilityState = $state.raw(EMPTY_MESSAGE_SCROLLER_VISIBILITY_STATE);
    /** true until the opening position is applied; hides the viewport (data-pending-scroll) meanwhile */
    pendingDefaultScroll = $state(false);
    /** keep the first visible row stable on prepend (MessageScrollerViewport's preserveScrollOnPrepend) */
    preserveScrollOnPrepend = true;

    #options: () => MessageScrollerOptions;
    #scrollableSnapshot: MessageScrollerScrollable = EMPTY_MESSAGE_SCROLLER_SCROLLABLE;
    #visibilitySnapshot: MessageScrollerVisibilityState = EMPTY_MESSAGE_SCROLLER_VISIBILITY_STATE;
    #visibilityListeners = 0;

    #root: HTMLElement | null = null;
    #viewport: HTMLElement | null = null;
    #content: HTMLElement | null = null;
    #spacer: HTMLElement | null = null;

    #mode: MessageScrollerMode;
    #autoscrolling = false;
    #autoscrollingTimeout: ReturnType<typeof setTimeout> | null = null;
    #streamingTurn: HTMLElement | null = null;
    #defaultScrollPosition: MessageScrollerDefaultScrollPosition;
    #defaultScrollPositionApplied = false;
    #firstItem: HTMLElement | null = null;
    #itemCount = 0;
    #lastScrollTop = 0;
    #messageElements = new Map<string, HTMLElement>();
    #pendingScrollToMessage: PendingScrollToMessage | null = null;
    #prependRestore: PrependAnchor | null = null;
    #spacerGap = 0;
    #spacerHeight = 0;
    #stateFrame: number | null = null;
    #visibilityFrame: number | null = null;
    #pendingScrollFrame: number | null = null;
    #visibilityObserver: IntersectionObserver | null = null;
    #visibleMessageIds = new Set<string>();
    #handledScrollAnchors = new WeakSet<HTMLElement>();

    constructor(options: () => MessageScrollerOptions) {
        this.#options = options;

        const { autoScroll, defaultScrollPosition } = this.#opts;

        this.#mode = autoScroll ? 'following-bottom' : 'free-scrolling';
        this.#defaultScrollPosition = defaultScrollPosition;
        this.pendingDefaultScroll = defaultScrollPosition === 'end' || defaultScrollPosition === 'last-anchor';
    }

    /**
     * the latest provider options, read without making the caller depend on them
     */
    get #opts(): MessageScrollerOptions {
        return untrack(this.#options);
    }

    /**
     * the provider's layout effects, run on mount and when autoScroll or defaultScrollPosition change: a
     * changed opening position is applied again; then the opening position (or, without rows, the end of
     * the pending hold) and the follow state for the current autoScroll
     */
    sync = (autoScroll: boolean, defaultScrollPosition: MessageScrollerDefaultScrollPosition): void => {
        untrack(() => this.#sync(autoScroll, defaultScrollPosition));
    };

    /**
     * the body of sync, outside any reactive tracking
     */
    #sync(autoScroll: boolean, defaultScrollPosition: MessageScrollerDefaultScrollPosition): void {
        if (defaultScrollPosition !== this.#defaultScrollPosition) {
            this.#defaultScrollPosition = defaultScrollPosition;
            this.#defaultScrollPositionApplied = false;
        }

        if (!this.#applyDefaultScrollPosition() && this.#itemCount === 0) this.pendingDefaultScroll = false;

        if (autoScroll && this.#mode === 'following-bottom' && this.#itemCount > 0) {
            this.scrollToEnd({ behavior: 'auto' });
            return;
        }

        this.#commitScrollState();
    }

    /**
     * cancel every pending frame and timer and stop observing (provider unmount)
     */
    destroy = (): void => {
        if (this.#stateFrame !== null) cancelAnimationFrame(this.#stateFrame);
        if (this.#visibilityFrame !== null) cancelAnimationFrame(this.#visibilityFrame);
        if (this.#pendingScrollFrame !== null) cancelAnimationFrame(this.#pendingScrollFrame);
        if (this.#autoscrollingTimeout !== null) clearTimeout(this.#autoscrollingTimeout);

        this.#stateFrame = null;
        this.#visibilityFrame = null;
        this.#pendingScrollFrame = null;
        this.#autoscrollingTimeout = null;
        this.#visibilityObserver?.disconnect();
        this.#visibilityObserver = null;
    };

    /**
     * MessageScroller's frame element: mirrors the scroll state attributes
     */
    attachRoot = (node: HTMLElement): (() => void) => {
        return untrack(() => {
            this.#root = node;
            this.#writeStateAttributes(this.#scrollableSnapshot);

            return () => {
                if (this.#root === node) this.#root = null;
            };
        });
    };

    /**
     * MessageScrollerViewport: mirrors the state attributes, applies the opening position when the rows
     * are already there, and follows its size (coalesced onto a frame, since a resize moves the spacer
     * inside the observed content)
     */
    attachViewport = (node: HTMLElement): (() => void) => {
        return untrack(() => {
            this.#viewport = node;
            this.#writeStateAttributes(this.#scrollableSnapshot);
            if (this.#visibilityListeners > 0 && !this.#visibilityObserver) this.#observeVisibility();
            /** the content may have attached first (child attachments run before the parent's) */
            this.#applyDefaultScrollPosition();

            const stopResize = this.#observeResize(node);

            return () => {
                stopResize();
                if (this.#viewport === node) this.#viewport = null;
            };
        });
    };

    /**
     * MessageScrollerContent: reconciles the scroll position on mount and whenever rows are added, removed or
     * resized. The tail spacer is its last child, found here so the first reconcile already skips it.
     */
    attachContent = (node: HTMLElement): (() => void) => {
        return untrack(() => {
            this.#content = node;
            this.#setSpacer(node.querySelector<HTMLElement>(':scope > [data-message-scroller-spacer]'));
            this.#handleContentChange();

            const mutations =
                typeof MutationObserver === 'undefined'
                    ? null
                    : new MutationObserver(() => this.#handleContentChange());
            mutations?.observe(node, { childList: true });

            const stopResize = this.#observeResize(node);

            return () => {
                mutations?.disconnect();
                stopResize();
                if (this.#content === node) this.#content = null;
            };
        });
    };

    /**
     * a MessageScrollerItem with a messageId: makes it reachable by scrollToMessage and visibility tracking
     */
    registerMessage = (messageId: string, element: HTMLElement): (() => void) => {
        return untrack(() => {
            this.#messageElements.set(messageId, element);
            this.#visibilityObserver?.observe(element);
            this.#scheduleVisibilitySync();

            if (this.#pendingScrollToMessage?.messageId === messageId) this.#schedulePendingScrollToMessageFlush();

            return () => {
                if (this.#messageElements.get(messageId) !== element) return;

                this.#messageElements.delete(messageId);
                this.#visibleMessageIds.delete(messageId);
                this.#visibilityObserver?.unobserve(element);
                this.#scheduleVisibilitySync();
            };
        });
    };

    /**
     * native scroll: drain a stranded spacer, publish the state, re-capture the prepend anchor
     */
    handleScroll = (): void => {
        this.#drainReleasedSpacer();
        this.#commitScrollState();
        this.#scheduleVisibilitySync();
        this.#capturePrependAnchor();
    };

    /**
     * a scroll key on the focused viewport counts as scroll intent
     */
    handleKeyDown = (event: KeyboardEvent): void => {
        if (USER_SCROLL_KEYS.has(event.key)) this.handleUserScrollIntent();
    };

    /**
     * wheel, touch and scroll keys: a deliberate gesture releases follow, anchoring and in-flight jumps
     */
    handleUserScrollIntent = (): void => {
        if (
            this.#mode === 'following-bottom' ||
            this.#mode === 'anchored-to-message' ||
            this.#mode === 'settling-jump'
        ) {
            this.#streamingTurn = null;
            this.#mode = 'free-scrolling';
        }
    };

    /**
     * reference-counted visibility tracking: the first subscriber starts the IntersectionObserver, the last
     * one stops it and resets the snapshot
     */
    subscribeVisibility = (): (() => void) => {
        this.#visibilityListeners += 1;
        if (this.#visibilityListeners === 1) this.#observeVisibility();

        return () => {
            this.#visibilityListeners -= 1;
            if (this.#visibilityListeners === 0) this.#unobserveVisibility();
        };
    };

    /**
     * scroll to the top of the transcript and stop following
     */
    scrollToStart = ({ behavior = 'auto' }: MessageScrollerScrollOptions = {}): boolean => {
        if (!this.#viewport) return false;

        this.#setTailSpacerHeight(0);
        this.#streamingTurn = null;
        this.#mode = 'free-scrolling';
        this.#scrollToPosition(0, { behavior });
        this.#scheduleVisibilitySync();

        return true;
    };

    /**
     * scroll to the end of the transcript; re-arms following when autoScroll is on
     */
    scrollToEnd = ({ behavior = 'auto' }: MessageScrollerScrollOptions = {}): boolean => {
        const viewport = this.#viewport;
        if (!viewport) return false;

        this.#setTailSpacerHeight(0);
        this.#streamingTurn = null;
        this.#mode = this.#opts.autoScroll ? 'following-bottom' : 'free-scrolling';
        this.#scrollToPosition(getMaxScrollTop(viewport), { autoscrolling: true, behavior });
        this.#scheduleVisibilitySync();

        return true;
    };

    /**
     * jump to a row by messageId. A row that isn't mounted yet (async transcript) is queued and flushed when
     * it registers; an explicit jump also marks the opening position as applied.
     */
    scrollToMessage = (messageId: string, options?: MessageScrollerScrollOptions): boolean => {
        const element = this.#messageElements.get(messageId);

        if (!element) {
            if (this.#itemCount !== 0) return false;

            this.#pendingScrollToMessage = { messageId, options };
            this.#markDefaultScrollPositionApplied();

            return true;
        }

        this.#markDefaultScrollPositionApplied();

        if (this.#scrollToElement(element, options)) {
            this.#pendingScrollToMessage = null;
            return true;
        }

        this.#pendingScrollToMessage = { messageId, options };

        return true;
    };

    /**
     * write data-scrollable / data-autoscrolling on the frame and the viewport
     */
    #writeStateAttributes(state: MessageScrollerScrollable): void {
        const scrollable = [state.start && 'start', state.end && 'end'].filter(Boolean).join(' ');

        for (const element of [this.#root, this.#viewport]) {
            if (!element) continue;

            if (scrollable) element.setAttribute('data-scrollable', scrollable);
            else element.removeAttribute('data-scrollable');

            element.toggleAttribute('data-autoscrolling', this.#autoscrolling);
        }
    }

    /**
     * the one follow-bottom transition: arm at the bottom, release on a scroll up (a scrollbar drag
     * included), never during a programmatic scroll or while a turn is held at the reading line
     */
    #reconcileFollowMode(scrollable: MessageScrollerScrollable): void {
        const scrollTop = this.#viewport?.scrollTop ?? 0;
        const scrolledUp = scrollTop < this.#lastScrollTop - SCROLL_POSITION_EPSILON;

        this.#lastScrollTop = scrollTop;

        if (
            this.#opts.autoScroll &&
            !scrollable.end &&
            this.#spacerHeight === 0 &&
            this.#mode !== 'settling-jump' &&
            this.#mode !== 'anchored-to-message'
        ) {
            this.#mode = 'following-bottom';
        } else if (this.#mode === 'following-bottom' && scrollable.end && scrolledUp && !this.#autoscrolling) {
            this.#mode = 'free-scrolling';
        }
    }

    /**
     * measure, reconcile follow mode and publish. While following, the gap a streamed chunk just opened is
     * not published, so the scroll button doesn't strobe once per chunk.
     */
    #commitScrollState(): void {
        const next = getMessageScrollerScrollable({
            content: this.#content,
            scrollEdgeThreshold: this.#opts.scrollEdgeThreshold,
            spacer: this.#spacer,
            viewport: this.#viewport,
        });

        this.#reconcileFollowMode(next);

        const published = this.#mode === 'following-bottom' ? { ...next, end: false } : next;

        this.#writeStateAttributes(published);

        if (published.start !== this.#scrollableSnapshot.start || published.end !== this.#scrollableSnapshot.end) {
            this.#scrollableSnapshot = published;
            this.scrollable = published;
        }
    }

    /**
     * commit the scroll state on the next frame (once per frame)
     */
    #scheduleStateCommit(): void {
        if (this.#stateFrame !== null) return;

        this.#stateFrame = requestAnimationFrame(() => {
            this.#stateFrame = null;
            this.#commitScrollState();
        });
    }

    /**
     * recompute the visibility snapshot on the next frame, only while someone subscribes
     */
    #scheduleVisibilitySync(): void {
        if (this.#visibilityListeners === 0 || this.#visibilityFrame !== null) return;

        this.#visibilityFrame = requestAnimationFrame(() => {
            this.#visibilityFrame = null;
            if (this.#visibilityListeners === 0) return;

            const { scrollMargin, scrollPreviousItemPeek } = this.#opts;

            this.#setVisibility(
                getMessageScrollerVisibilityState({
                    content: this.#content,
                    scrollMargin,
                    scrollPreviousItemPeek,
                    spacer: this.#spacer,
                    viewport: this.#viewport,
                    visibleMessageIds: this.#visibleMessageIds,
                }),
            );
        });
    }

    /**
     * publish a visibility snapshot when it really changed
     */
    #setVisibility(next: MessageScrollerVisibilityState): void {
        const current = this.#visibilitySnapshot;
        const same =
            current.currentAnchorId === next.currentAnchorId &&
            current.visibleMessageIds.length === next.visibleMessageIds.length &&
            current.visibleMessageIds.every((messageId, index) => messageId === next.visibleMessageIds[index]);

        if (same) return;

        this.#visibilitySnapshot = next;
        this.visibility = next;
    }

    /**
     * start the IntersectionObserver whose root top edge is shrunk to the reading line
     */
    #observeVisibility(): void {
        const viewport = this.#viewport;
        if (!viewport || this.#visibilityListeners === 0) return;

        if (typeof IntersectionObserver === 'undefined') {
            this.#scheduleVisibilitySync();
            return;
        }

        if (!this.#visibilityObserver) {
            const { scrollMargin, scrollPreviousItemPeek } = this.#opts;

            this.#visibilityObserver = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        const messageId = (entry.target as HTMLElement).dataset.messageId;
                        if (!messageId) continue;

                        if (entry.isIntersecting) this.#visibleMessageIds.add(messageId);
                        else this.#visibleMessageIds.delete(messageId);
                    }

                    this.#scheduleVisibilitySync();
                },
                {
                    root: viewport,
                    rootMargin: `${-(scrollMargin + scrollPreviousItemPeek)}px 0px 0px 0px`,
                    threshold: [0, 0.01, 0.5, 1],
                },
            );
        }

        this.#messageElements.forEach((element) => this.#visibilityObserver?.observe(element));
        this.#scheduleVisibilitySync();
    }

    /**
     * stop visibility tracking and reset the snapshot
     */
    #unobserveVisibility(): void {
        if (this.#visibilityFrame !== null) {
            cancelAnimationFrame(this.#visibilityFrame);
            this.#visibilityFrame = null;
        }

        this.#visibilityObserver?.disconnect();
        this.#visibilityObserver = null;
        this.#visibleMessageIds.clear();
        this.#setVisibility(EMPTY_MESSAGE_SCROLLER_VISIBILITY_STATE);
    }

    /**
     * hold data-autoscrolling for a moment during a programmatic scroll (the scrollbar hides meanwhile)
     */
    #setAutoScrolling(autoscrolling: boolean): void {
        if (this.#autoscrollingTimeout !== null) {
            clearTimeout(this.#autoscrollingTimeout);
            this.#autoscrollingTimeout = null;
        }

        if (this.#autoscrolling !== autoscrolling) {
            this.#autoscrolling = autoscrolling;
            this.#commitScrollState();
        }

        if (autoscrolling) {
            this.#autoscrollingTimeout = setTimeout(() => {
                this.#autoscrollingTimeout = null;
                this.#autoscrolling = false;
                this.#commitScrollState();
            }, AUTOSCROLLING_CLEAR_DELAY);
        }
    }

    /**
     * write the tail spacer's reserved height (hidden at zero); its negative margin cancels the flex gap
     */
    #setTailSpacerHeight(height: number): void {
        const spacer = this.#spacer;
        if (!spacer) return;

        const nextHeight = Math.max(0, Math.ceil(height));
        if (this.#spacerHeight === nextHeight) return;

        this.#spacerHeight = nextHeight;
        spacer.hidden = nextHeight === 0;
        spacer.style.height = `${nextHeight}px`;
        spacer.style.marginTop = nextHeight > 0 ? `${-this.#spacerGap}px` : '';
    }

    /**
     * remember the tail spacer and the content gap it has to cancel
     */
    #setSpacer(spacer: HTMLElement | null): void {
        this.#spacer = spacer;
        this.#spacerGap = getFlexGap(spacer?.parentElement ?? null);
    }

    /**
     * move the viewport; a move within the epsilon is snapped and committed at once
     */
    #scrollToPosition(
        scrollTop: number,
        { behavior = 'auto', autoscrolling = false }: { behavior?: ScrollBehavior; autoscrolling?: boolean } = {},
    ): void {
        const viewport = this.#viewport;
        if (!viewport) return;

        const nextScrollTop = Math.max(0, scrollTop);

        if (Math.abs(viewport.scrollTop - nextScrollTop) <= SCROLL_POSITION_EPSILON) {
            viewport.scrollTop = nextScrollTop;
            this.#commitScrollState();
            return;
        }

        if (autoscrolling) this.#setAutoScrolling(true);

        viewport.scrollTo({ top: nextScrollTop, behavior });
        this.#scheduleStateCommit();
    }

    /**
     * align a row in the viewport, reserving tail-spacer room so even the last row can reach the top.
     * keepPreviousPeek places it at the reading line and holds it there while a reply streams below.
     */
    #scrollToElement(
        element: HTMLElement,
        {
            align = 'start',
            behavior = 'auto',
            scrollMargin = this.#opts.scrollMargin,
        }: MessageScrollerScrollOptions = {},
        { keepPreviousPeek = false }: { keepPreviousPeek?: boolean } = {},
    ): boolean {
        const content = this.#content;
        const viewport = this.#viewport;

        if (!content || !viewport || !content.contains(element)) return false;

        const scrollTop = getElementScrollTop({
            align,
            element,
            scrollMargin: keepPreviousPeek ? scrollMargin + this.#opts.scrollPreviousItemPeek : scrollMargin,
            spacer: this.#spacer,
            viewport,
        });

        this.#setTailSpacerHeight(getTailSpacerHeight({ content, scrollTop, spacer: this.#spacer, viewport }));

        /** seed the prepend anchor with the jump target, so a prepend before the scroll settles keeps it */
        this.#prependRestore = { element, viewportTop: getElementViewportTop(element, viewport) };

        this.#mode = keepPreviousPeek ? 'anchored-to-message' : 'settling-jump';
        this.#streamingTurn = keepPreviousPeek ? element : null;

        this.#scrollToPosition(scrollTop, { behavior });
        this.#scheduleVisibilitySync();

        return true;
    }

    /**
     * re-place the held turn so the spacer follows the new content height
     */
    #reanchorToAnchoredMessage(): boolean {
        const element = this.#streamingTurn;

        if (!element || !element.isConnected || this.#mode !== 'anchored-to-message') return false;

        return this.#scrollToElement(element, { align: 'start' }, { keepPreviousPeek: true });
    }

    /**
     * run a queued scrollToMessage once its row exists
     */
    #flushPendingScrollToMessage(): boolean {
        const pending = this.#pendingScrollToMessage;
        if (!pending) return false;

        const element = this.#messageElements.get(pending.messageId);
        if (!element || !this.#scrollToElement(element, pending.options)) return false;

        this.#pendingScrollToMessage = null;
        this.#markDefaultScrollPositionApplied();

        return true;
    }

    /**
     * flush a queued scrollToMessage on the next frame (its row just registered)
     */
    #schedulePendingScrollToMessageFlush(): void {
        if (this.#pendingScrollFrame !== null) return;

        this.#pendingScrollFrame = requestAnimationFrame(() => {
            this.#pendingScrollFrame = null;
            if (this.#flushPendingScrollToMessage()) this.#capturePrependAnchor();
        });
    }

    /**
     * the opening position is applied once: no more pending hold
     */
    #markDefaultScrollPositionApplied(): void {
        this.#defaultScrollPositionApplied = true;
        this.pendingDefaultScroll = false;
    }

    /**
     * open at the start, the end, or the last anchored turn (the end when that turn already fits)
     */
    #applyDefaultScrollPosition(): boolean {
        const position = this.#defaultScrollPosition;

        if (!position || this.#defaultScrollPositionApplied || this.#itemCount === 0) return false;

        let handled: boolean;

        if (position === 'last-anchor') {
            const content = this.#content;
            const viewport = this.#viewport;
            const anchor =
                content && viewport ? getLastScrollAnchor(getMessageScrollerItems(content, this.#spacer)) : null;

            if (!content || !viewport || !anchor) {
                handled = this.scrollToEnd({ behavior: 'auto' });
            } else {
                const anchorTop = getElementTop(anchor, viewport);
                const contentBottom = getContentBottom({ content, spacer: this.#spacer, viewport });
                const lastTurnFits = contentBottom - anchorTop <= viewport.clientHeight;

                handled = lastTurnFits
                    ? this.scrollToEnd({ behavior: 'auto' })
                    : this.#scrollToElement(anchor, { align: 'start' }, { keepPreviousPeek: true });
            }
        } else {
            handled =
                position === 'end' ? this.scrollToEnd({ behavior: 'auto' }) : this.scrollToStart({ behavior: 'auto' });
        }

        if (!handled) return false;

        this.#markDefaultScrollPositionApplied();

        return true;
    }

    /**
     * put the remembered row back where it was in the viewport; a no-op where native scroll anchoring
     * already did it
     */
    #restorePrependedAnchor(): boolean {
        const anchor = this.#prependRestore;
        const viewport = this.#viewport;

        if (!anchor || !viewport || !anchor.element.isConnected) return false;

        const delta = getElementViewportTop(anchor.element, viewport) - anchor.viewportTop;
        if (Math.abs(delta) <= SCROLL_POSITION_EPSILON) return false;

        viewport.scrollTop += delta;
        anchor.viewportTop = getElementViewportTop(anchor.element, viewport);
        this.#scheduleStateCommit();
        this.#scheduleVisibilitySync();

        return true;
    }

    /**
     * remember the first visible row and its offset, for the next prepend
     */
    #capturePrependAnchor(): void {
        const content = this.#content;
        const viewport = this.#viewport;

        if (!content || !viewport) {
            this.#prependRestore = null;
            return;
        }

        const anchor = getFirstVisibleMessageItem({ content, spacer: this.#spacer, viewport });

        this.#prependRestore = anchor
            ? { element: anchor, viewportTop: getElementViewportTop(anchor, viewport) }
            : null;
    }

    /**
     * reconcile the scroll position with changed rows. Branch order is load-bearing: pending jump, first
     * content, prepended, appended (new anchor), anchor in place, then follow or recommit.
     */
    #handleContentChange(): void {
        const content = this.#content;
        if (!content) return;

        const items = getMessageScrollerItems(content, this.#spacer);
        const previousItemCount = this.#itemCount;
        const previousFirstItem = this.#firstItem;

        this.#itemCount = items.length;
        this.#firstItem = items[0] ?? null;

        this.#reconcileScrollPosition(items, previousItemCount, previousFirstItem);
        this.#capturePrependAnchor();
    }

    /**
     * the branches of handleContentChange
     */
    #reconcileScrollPosition(
        items: HTMLElement[],
        previousItemCount: number,
        previousFirstItem: HTMLElement | null,
    ): void {
        const { autoScroll } = this.#opts;

        if (this.#flushPendingScrollToMessage()) return;

        if (previousItemCount === 0) {
            if (this.#applyDefaultScrollPosition()) return;
            if (items.length > 0 && autoScroll && this.scrollToEnd({ behavior: 'auto' })) return;

            this.#commitScrollState();
            this.#scheduleVisibilitySync();
            return;
        }

        const previousFirstItemIndex = previousFirstItem ? items.indexOf(previousFirstItem) : -1;

        if (this.preserveScrollOnPrepend && previousFirstItemIndex > 0) {
            this.#restorePrependedAnchor();
            return;
        }

        if (items.length > previousItemCount) {
            const anchor = getNewScrollAnchor(items, previousItemCount);

            if (anchor) {
                /** a batch of anchored turns arriving while following keeps following the end */
                if (
                    autoScroll &&
                    this.#mode === 'following-bottom' &&
                    hasMultipleNewScrollAnchors(items, previousItemCount)
                ) {
                    this.scrollToEnd({ behavior: 'auto' });
                    return;
                }

                this.#scrollToElement(anchor, { align: 'start' }, { keepPreviousPeek: true });
                this.#handledScrollAnchors.add(anchor);
                return;
            }
        }

        if (items.length === previousItemCount) {
            const anchor = getUnanchoredScrollAnchor(items, this.#handledScrollAnchors);

            if (anchor) {
                this.#scrollToElement(anchor, { align: 'start' }, { keepPreviousPeek: true });
                this.#handledScrollAnchors.add(anchor);
                return;
            }
        }

        if (this.#mode === 'following-bottom' && autoScroll) {
            this.scrollToEnd({ behavior: 'auto' });
        } else {
            this.#commitScrollState();
            this.#scheduleVisibilitySync();
        }
    }

    /**
     * shrink a spacer stranded by a manual scroll during an anchored turn as the reader (or the reply)
     * reaches into it; hands back to following once it is gone. True when it drained to zero.
     */
    #drainReleasedSpacer(): boolean {
        if (
            !this.#opts.autoScroll ||
            this.#spacerHeight <= 0 ||
            this.#mode === 'following-bottom' ||
            this.#mode === 'anchored-to-message' ||
            this.#mode === 'settling-jump' ||
            this.#autoscrolling
        ) {
            return false;
        }

        const viewport = this.#viewport;
        const content = this.#content;
        if (!viewport || !content) return false;

        const contentBottom = getContentBottom({ content, spacer: this.#spacer, viewport });
        const viewportBottom = viewport.scrollTop + viewport.clientHeight;

        if (viewportBottom - contentBottom <= 0) return false;

        const nextSpacerHeight = Math.max(0, contentBottom + this.#spacerHeight - viewportBottom);

        if (nextSpacerHeight === 0) {
            this.scrollToEnd({ behavior: 'auto' });
            return true;
        }

        this.#setTailSpacerHeight(nextSpacerHeight);

        return false;
    }

    /**
     * viewport or content resized: keep following, hold the anchored turn (handing over to following once
     * the reply has consumed the spacer), or drain a stranded spacer
     */
    #handleResize = (): void => {
        const { autoScroll } = this.#opts;

        if (this.#mode === 'following-bottom' && autoScroll) {
            this.scrollToEnd({ behavior: 'auto' });
            return;
        }

        const previousSpacerHeight = this.#spacerHeight;

        if (this.#reanchorToAnchoredMessage()) {
            if (autoScroll && previousSpacerHeight > 0 && this.#spacerHeight === 0)
                this.scrollToEnd({ behavior: 'auto' });
            return;
        }

        if (this.#drainReleasedSpacer()) return;

        this.#scheduleStateCommit();
        this.#scheduleVisibilitySync();
    };

    /**
     * ResizeObserver coalesced onto a frame (resizing an observed element during delivery loops)
     */
    #observeResize(node: HTMLElement): () => void {
        if (typeof ResizeObserver === 'undefined') return () => {};

        let frame = 0;
        const observer = new ResizeObserver(() => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(this.#handleResize);
        });

        observer.observe(node);

        return () => {
            cancelAnimationFrame(frame);
            observer.disconnect();
        };
    }
}
