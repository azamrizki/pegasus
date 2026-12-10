/**
 * define import
 */
import type { Popper } from '@/frontend/components/core/composables/usePopper.svelte';

import { createContext } from 'svelte';

/**
 * define types
 */
export type TooltipState = 'closed' | 'delayed-open' | 'instant-open';

export interface TooltipProviderContext {
    readonly delayDuration: number;
    readonly disableHoverableContent: boolean;
    /** false right after a tooltip closed (within skipDelayDuration): the next one opens instantly */
    readonly isOpenDelayed: boolean;
    /** the pointer is crossing the grace area between a trigger and its content */
    readonly isPointerInTransit: boolean;
    onOpen: () => void;
    onClose: () => void;
    onPointerInTransitChange: (inTransit: boolean) => void;
}

export interface TooltipContext {
    readonly open: boolean;
    readonly stateAttribute: TooltipState;
    readonly contentId: string;
    readonly disableHoverableContent: boolean;
    readonly popper: Popper;
    readonly provider: TooltipProviderContext;
    /** the trigger element: the grace area and the scroll check measure it */
    trigger: HTMLElement | null;
    onTriggerEnter: () => void;
    onTriggerLeave: () => void;
    onOpen: () => void;
    onClose: () => void;
}

/**
 * define export
 */
export const [getTooltipProviderContext, setTooltipProviderContext, hasTooltipProviderContext] =
    createContext<TooltipProviderContext>();
export const [getTooltipContext, setTooltipContext] = createContext<TooltipContext>();
