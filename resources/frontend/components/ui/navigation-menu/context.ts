/**
 * define import
 */
import type { Snippet } from 'svelte';
import type { HTMLAttributes } from 'svelte/elements';
import type { Direction } from '@/frontend/components/ui/direction';
import type {
    FocusOutsideEvent,
    PointerDownOutsideEvent,
} from '@/frontend/components/core/composables/useDismissableLayer.svelte';
import type { Orientation } from '@/frontend/components/core/composables/useRovingFocus.svelte';
import type { FocusGroup } from './focusGroup';

import { createContext } from 'svelte';

/**
 * define types
 */
export interface NavigationMenuTrigger {
    value: string;
    node: HTMLElement;
}

export interface NavigationMenuLayerHandlers {
    onEscapeKeyDown?: (event: KeyboardEvent) => void;
    onPointerDownOutside?: (event: PointerDownOutsideEvent) => void;
    onFocusOutside?: (event: FocusOutsideEvent) => void;
    onInteractOutside?: (event: PointerDownOutsideEvent | FocusOutsideEvent) => void;
}

/** what a NavigationMenuContent hands to the Viewport, which renders it (Radix's ViewportContentMounter) */
export interface NavigationMenuViewportContent {
    readonly item: NavigationMenuItemContext;
    readonly forceMount: boolean;
    readonly props: HTMLAttributes<HTMLDivElement>;
    readonly handlers: NavigationMenuLayerHandlers;
    readonly children: Snippet | undefined;
}

export interface NavigationMenuContext {
    readonly value: string;
    readonly previousValue: string;
    readonly baseId: string;
    readonly dir: Direction;
    readonly orientation: Orientation;
    readonly root: HTMLElement | null;
    /** a NavigationMenuViewport is mounted: contents render inside it instead of under their item */
    hasViewport: boolean;
    /** the viewport element while it is rendered */
    viewport: HTMLElement | null;
    /** the List's wrapper, where the Indicator renders */
    indicatorTrack: HTMLElement | null;
    readonly viewportContent: Map<string, NavigationMenuViewportContent>;
    /** triggers in document order (Radix's Collection) */
    getTriggers: () => NavigationMenuTrigger[];
    registerTrigger: (trigger: NavigationMenuTrigger) => () => void;
    onTriggerEnter: (value: string) => void;
    onTriggerLeave: () => void;
    onContentEnter: () => void;
    onContentLeave: () => void;
    onItemSelect: (value: string) => void;
    onItemDismiss: () => void;
}

export interface NavigationMenuItemContext {
    readonly value: string;
    trigger: HTMLElement | null;
    content: HTMLElement | null;
    focusProxy: HTMLElement | null;
    wasEscapeClose: boolean;
    /** focus the first (or last) tabbable of the content, restoring its tab order first */
    onEntryKeyDown: (side?: 'start' | 'end') => void;
    onFocusProxyEnter: (side?: 'start' | 'end') => void;
    /** take the content's tabbables out of the tab order, so Tab skips a content left open */
    onRootContentClose: () => void;
    onContentFocusOutside: () => void;
}

/**
 * define export
 */
export const [getNavigationMenuContext, setNavigationMenuContext] = createContext<NavigationMenuContext>();
export const [getNavigationMenuItemContext, setNavigationMenuItemContext] = createContext<NavigationMenuItemContext>();
export const [getFocusGroupContext, setFocusGroupContext, hasFocusGroupContext] = createContext<FocusGroup>();
