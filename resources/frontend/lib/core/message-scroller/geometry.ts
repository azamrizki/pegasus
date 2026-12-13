/**
 * define import
 */
import type {
    MessageScrollerScrollable,
    MessageScrollerScrollAlign,
    MessageScrollerVisibilityState,
} from '@/frontend/types/components/core/message-scroller';

import {
    EMPTY_MESSAGE_SCROLLER_SCROLLABLE,
    EMPTY_MESSAGE_SCROLLER_VISIBILITY_STATE,
    SCROLL_POSITION_EPSILON,
} from '@/frontend/types/components/core/message-scroller';

/**
 * define types
 */
interface ViewportGeometry {
    content: HTMLElement;
    spacer: HTMLElement | null;
    viewport: HTMLElement;
}

/**
 * define export
 *
 * Pure DOM measurements for the message scroller, ported from @shadcn/react's geometry module.
 */

/**
 * which edges the viewport can still scroll toward; the tail spacer does not count as content
 */
export function getMessageScrollerScrollable({
    content,
    scrollEdgeThreshold,
    spacer,
    viewport,
}: {
    content: HTMLElement | null;
    scrollEdgeThreshold: number;
    spacer: HTMLElement | null;
    viewport: HTMLElement | null;
}): MessageScrollerScrollable {
    if (!viewport || !content) return EMPTY_MESSAGE_SCROLLER_SCROLLABLE;

    const contentBottom = getContentBottom({ content, spacer, viewport });

    return {
        start: viewport.scrollTop > scrollEdgeThreshold,
        end: contentBottom - viewport.scrollTop - viewport.clientHeight > scrollEdgeThreshold,
    };
}

/**
 * visible rows and the current anchored turn, measured against the reading line
 * (scrollMargin + scrollPreviousItemPeek below the viewport top)
 */
export function getMessageScrollerVisibilityState({
    content,
    scrollMargin,
    scrollPreviousItemPeek,
    spacer,
    viewport,
    visibleMessageIds,
}: {
    content: HTMLElement | null;
    scrollMargin: number;
    scrollPreviousItemPeek: number;
    spacer: HTMLElement | null;
    viewport: HTMLElement | null;
    visibleMessageIds: Set<string>;
}): MessageScrollerVisibilityState {
    if (!content || !viewport) return EMPTY_MESSAGE_SCROLLER_VISIBILITY_STATE;

    const viewportRect = viewport.getBoundingClientRect();
    const lineTop = viewportRect.top + scrollMargin + scrollPreviousItemPeek;
    const trackByLayout = typeof IntersectionObserver === 'undefined';

    const visible: string[] = [];
    let currentAnchorId: string | null = null;

    for (const item of getMessageScrollerItems(content, spacer)) {
        const messageId = item.dataset.messageId;
        if (!messageId) continue;

        const isAnchor = item.dataset.scrollAnchor === 'true';
        const rect = isAnchor || trackByLayout ? item.getBoundingClientRect() : null;
        const isVisible =
            trackByLayout && rect
                ? rect.bottom > lineTop && rect.top < viewportRect.bottom
                : visibleMessageIds.has(messageId);

        if (isVisible) visible.push(messageId);

        /** current is the last anchor to have reached the reading line */
        if (isAnchor && rect && rect.top <= lineTop + SCROLL_POSITION_EPSILON) currentAnchorId = messageId;
    }

    if (visible.length === 0 && currentAnchorId === null) return EMPTY_MESSAGE_SCROLLER_VISIBILITY_STATE;

    return { currentAnchorId, visibleMessageIds: visible };
}

/**
 * the transcript rows: every element child of the content except the tail spacer
 */
export function getMessageScrollerItems(content: HTMLElement, spacer: HTMLElement | null): HTMLElement[] {
    return Array.from(content.children).filter(
        (child): child is HTMLElement => child instanceof HTMLElement && child !== spacer,
    );
}

/**
 * the first scroll anchor among the rows appended after previousItemCount
 */
export function getNewScrollAnchor(items: HTMLElement[], previousItemCount: number): HTMLElement | null {
    for (let index = previousItemCount; index < items.length; index++) {
        if (items[index]?.dataset.scrollAnchor === 'true') return items[index];
    }

    return null;
}

/**
 * the first scroll anchor that has not been anchored yet (a row that became an anchor in place)
 */
export function getUnanchoredScrollAnchor(
    items: HTMLElement[],
    handledAnchors: WeakSet<HTMLElement>,
): HTMLElement | null {
    for (const item of items) {
        if (item.dataset.scrollAnchor === 'true' && !handledAnchors.has(item)) return item;
    }

    return null;
}

/**
 * whether more than one scroll anchor arrived in the same append batch
 */
export function hasMultipleNewScrollAnchors(items: HTMLElement[], previousItemCount: number): boolean {
    let count = 0;

    for (let index = previousItemCount; index < items.length; index++) {
        if (items[index]?.dataset.scrollAnchor !== 'true') continue;

        count += 1;
        if (count > 1) return true;
    }

    return false;
}

/**
 * the last scroll anchor of the transcript
 */
export function getLastScrollAnchor(items: HTMLElement[]): HTMLElement | null {
    for (let index = items.length - 1; index >= 0; index--) {
        if (items[index]?.dataset.scrollAnchor === 'true') return items[index];
    }

    return null;
}

/**
 * the first row with a messageId that intersects the viewport
 */
export function getFirstVisibleMessageItem({ content, spacer, viewport }: ViewportGeometry): HTMLElement | null {
    const viewportRect = viewport.getBoundingClientRect();

    for (const item of getMessageScrollerItems(content, spacer)) {
        if (!item.dataset.messageId) continue;

        const rect = item.getBoundingClientRect();
        if (rect.bottom > viewportRect.top && rect.top < viewportRect.bottom) return item;
    }

    return null;
}

/**
 * the scrollTop that aligns the element to the viewport start, center, end or nearest edge
 */
export function getElementScrollTop({
    align,
    element,
    scrollMargin,
    spacer,
    viewport,
}: {
    align: MessageScrollerScrollAlign;
    element: HTMLElement;
    scrollMargin: number;
    spacer: HTMLElement | null;
    viewport: HTMLElement;
}): number {
    const elementTop = getElementTop(element, viewport);
    const elementHeight = element.getBoundingClientRect().height;
    const contentPadding = getContentBlockPadding(spacer);

    if (align === 'center') {
        const insetHeight = Math.max(0, viewport.clientHeight - contentPadding.start - contentPadding.end);

        return elementTop - contentPadding.start - (insetHeight - elementHeight) / 2 - scrollMargin;
    }

    if (align === 'end') return elementTop - viewport.clientHeight + elementHeight + contentPadding.end + scrollMargin;

    if (align === 'nearest') {
        const elementBottom = elementTop + elementHeight;
        const viewportTop = viewport.scrollTop + contentPadding.start;
        const viewportBottom = viewport.scrollTop + viewport.clientHeight - contentPadding.end;

        if (elementTop >= viewportTop && elementBottom <= viewportBottom) return viewport.scrollTop;
        if (elementTop < viewportTop) return elementTop - contentPadding.start - scrollMargin;

        return elementBottom - viewport.clientHeight + contentPadding.end + scrollMargin;
    }

    return elementTop - contentPadding.start - scrollMargin;
}

/**
 * the element's top in the viewport's scroll coordinates
 */
export function getElementTop(element: HTMLElement, viewport: HTMLElement): number {
    return element.getBoundingClientRect().top - viewport.getBoundingClientRect().top + viewport.scrollTop;
}

/**
 * the element's top relative to the visible top of the viewport
 */
export function getElementViewportTop(element: HTMLElement, viewport: HTMLElement): number {
    return element.getBoundingClientRect().top - viewport.getBoundingClientRect().top;
}

/**
 * the spacer height that lets the viewport reach scrollTop: the room below the last row
 */
export function getTailSpacerHeight({
    content,
    scrollTop,
    spacer,
    viewport,
}: ViewportGeometry & { scrollTop: number }): number {
    return scrollTop + viewport.clientHeight - getContentBottom({ content, spacer, viewport });
}

/**
 * the bottom of the last row plus the content's end padding, in scroll coordinates (spacer excluded)
 */
export function getContentBottom({ content, spacer, viewport }: ViewportGeometry): number {
    const padding = getBlockPadding(content);
    const viewportRect = viewport.getBoundingClientRect();
    const scrollTop = viewport.scrollTop;
    let contentBottom = padding.start + padding.end;

    for (const item of getMessageScrollerItems(content, spacer)) {
        const rect = item.getBoundingClientRect();
        contentBottom = Math.max(contentBottom, rect.bottom - viewportRect.top + scrollTop + padding.end);
    }

    return contentBottom;
}

/**
 * the largest scrollTop the viewport accepts
 */
export function getMaxScrollTop(viewport: HTMLElement): number {
    return Math.max(0, viewport.scrollHeight - viewport.clientHeight);
}

/**
 * the content's block padding, found through the spacer's parent
 */
export function getContentBlockPadding(spacer: HTMLElement | null): { start: number; end: number } {
    const content = spacer?.parentElement;

    return content ? getBlockPadding(content) : { start: 0, end: 0 };
}

/**
 * the row gap of a flex container (the spacer cancels it with a negative margin)
 */
export function getFlexGap(element: HTMLElement | null): number {
    if (!element) return 0;

    const style = window.getComputedStyle(element);

    return readCssPixel(style.rowGap === 'normal' ? style.gap : style.rowGap);
}

/**
 * an element's computed block padding in pixels
 */
function getBlockPadding(element: HTMLElement): { start: number; end: number } {
    const style = window.getComputedStyle(element);

    return {
        end: readCssPixel(style.paddingBlockEnd || style.paddingBottom),
        start: readCssPixel(style.paddingBlockStart || style.paddingTop),
    };
}

/**
 * a computed CSS length in pixels, 0 when it isn't a number
 */
function readCssPixel(value: string | undefined): number {
    if (!value) return 0;

    const number = Number.parseFloat(value);

    return Number.isFinite(number) ? number : 0;
}
