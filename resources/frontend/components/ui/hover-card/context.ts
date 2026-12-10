/**
 * define import
 */
import type { Popper } from '@/frontend/components/core/composables/usePopper.svelte';

import { createContext } from 'svelte';

/**
 * define types
 */
export interface HoverCardContext {
    readonly open: boolean;
    readonly popper: Popper;
    /** open after openDelay (pointer enter, focus) */
    onOpen: () => void;
    /** close after closeDelay, unless the user is selecting text in the content */
    onClose: () => void;
    /** close now (Escape, outside pointer down) */
    onDismiss: () => void;
    /** text is selected in the content: leaving it doesn't close the card */
    hasSelection: boolean;
    /** a press started in the content: leaving it while dragging doesn't close the card */
    isPointerDownOnContent: boolean;
}

/**
 * define export
 */
export const [getHoverCardContext, setHoverCardContext] = createContext<HoverCardContext>();
