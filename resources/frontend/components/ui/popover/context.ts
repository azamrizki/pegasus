/**
 * define import
 */
import type { Popper } from '@/frontend/components/core/composables/usePopper.svelte';

import { createContext } from 'svelte';

/**
 * define types
 */
export interface PopoverContext {
    readonly open: boolean;
    readonly modal: boolean;
    readonly contentId: string;
    readonly popper: Popper;
    /** the trigger element: focus returns there, and pressing it is not an outside interaction */
    trigger: HTMLElement | null;
    /** a PopoverAnchor is mounted: it positions the content instead of the trigger */
    hasCustomAnchor: boolean;
    setOpen: (open: boolean) => void;
}

/**
 * define export
 */
export const [getPopoverContext, setPopoverContext] = createContext<PopoverContext>();
