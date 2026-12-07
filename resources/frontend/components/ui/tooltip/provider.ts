/**
 * define import
 */
import type { TooltipProviderContext } from './context';

/**
 * define types
 */
export interface TooltipProviderOptions {
    delayDuration: number;
    skipDelayDuration: number;
    disableHoverableContent: boolean;
}

/**
 * Radix's TooltipProvider state: shared open delay, and the skip window in which moving from one
 * tooltip to the next opens it instantly. The flags are plain fields (refs in Radix), not reactive.
 * Returns the context and a cleanup for the skip timer.
 */
export function createTooltipProvider(options: () => TooltipProviderOptions): [TooltipProviderContext, () => void] {
    let isOpenDelayed = true;
    let isPointerInTransit = false;
    let skipDelayTimer = 0;

    const context: TooltipProviderContext = {
        get delayDuration() {
            return options().delayDuration;
        },
        get disableHoverableContent() {
            return options().disableHoverableContent;
        },
        get isOpenDelayed() {
            return isOpenDelayed;
        },
        get isPointerInTransit() {
            return isPointerInTransit;
        },
        onOpen: () => {
            if (options().skipDelayDuration <= 0) return;
            window.clearTimeout(skipDelayTimer);
            isOpenDelayed = false;
        },
        onClose: () => {
            const { skipDelayDuration } = options();
            if (skipDelayDuration <= 0) return;
            window.clearTimeout(skipDelayTimer);
            skipDelayTimer = window.setTimeout(() => (isOpenDelayed = true), skipDelayDuration);
        },
        onPointerInTransitChange: (inTransit) => {
            isPointerInTransit = inTransit;
        },
    };

    /** plain clearTimeout: the cleanup also runs when a component is destroyed during SSR, where there is no window */
    return [context, () => clearTimeout(skipDelayTimer)];
}
