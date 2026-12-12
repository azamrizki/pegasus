/**
 * define import
 */
import type { Direction } from '@/frontend/components/ui/direction';

import { createContext } from 'svelte';

/**
 * define types
 */
export type ScrollAreaType = 'auto' | 'always' | 'scroll' | 'hover';

export type ScrollAreaOrientation = 'horizontal' | 'vertical';

export interface ScrollAreaScrollbarSlot {
    element: HTMLDivElement | null;
    offsetWidth: number;
    offsetHeight: number;
}

export interface ScrollAreaMetrics {
    viewportWidth: number;
    viewportHeight: number;
    scrollWidth: number;
    scrollHeight: number;
    scrollLeft: number;
    scrollTop: number;
}

export interface ScrollAreaContext {
    readonly type: ScrollAreaType;
    readonly dir: Direction;
    readonly scrollHideDelay: number;
    readonly viewport: HTMLDivElement | null;
    readonly hovered: boolean;
    readonly metrics: ScrollAreaMetrics;
    readonly scrollbars: Record<ScrollAreaOrientation, ScrollAreaScrollbarSlot>;
    enableScrollbar(orientation: ScrollAreaOrientation): () => void;
    onScroll(listener: () => void): () => void;
}

/**
 * define context
 *
 * ScrollArea owns the viewport and its measurements; each ScrollBar reads them and registers itself,
 * which turns native scrolling on for its axis and lets the root size the corner.
 */
export const [getScrollAreaContext, setScrollAreaContext] = createContext<ScrollAreaContext>();
