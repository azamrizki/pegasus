/**
 * define import
 */
import { createContext } from 'svelte';

/**
 * define types
 */
export interface ContextMenuContext {
    readonly open: boolean;
    readonly modal: boolean;
    setOpen: (open: boolean) => void;
}

/**
 * define export
 */
export const [getContextMenuContext, setContextMenuContext] = createContext<ContextMenuContext>();
