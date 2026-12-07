/**
 * define import
 */
import { createContext } from 'svelte';

/**
 * define types
 */
export interface DropdownMenuContext {
    readonly open: boolean;
    readonly modal: boolean;
    readonly triggerId: string;
    readonly contentId: string;
    /** the trigger element: focus returns there on close */
    trigger: HTMLElement | null;
    setOpen: (open: boolean) => void;
}

/**
 * define export
 */
export const [getDropdownMenuContext, setDropdownMenuContext] = createContext<DropdownMenuContext>();
