/**
 * define import
 */
import { createContext } from 'svelte';

/**
 * define types
 *
 * The content's own context (Radix's AlertDialogContentContext): the Cancel button registers itself so the
 * content can focus it on open.
 */
export interface AlertDialogContentContext {
    cancel: HTMLElement | null;
}

/**
 * define export
 */
export const [getAlertDialogContentContext, setAlertDialogContentContext] = createContext<AlertDialogContentContext>();
