/**
 * define import
 */
import { createContext } from 'svelte';

/**
 * define types
 */
export interface DialogContext {
    readonly open: boolean;
    readonly modal: boolean;
    readonly contentId: string;
    readonly titleId: string;
    readonly descriptionId: string;
    /** the trigger element: focus returns there when the dialog closes */
    trigger: HTMLElement | null;
    setOpen: (open: boolean) => void;
}

/**
 * define export
 */
export const [getDialogContext, setDialogContext] = createContext<DialogContext>();
