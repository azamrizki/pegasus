/**
 * define import
 */
import { createContext } from 'svelte';

/**
 * define types
 */
export interface CollapsibleContext {
    readonly open: boolean;
    readonly disabled: boolean;
    readonly contentId: string;
    toggle: () => void;
}

/**
 * define export
 */
export const [getCollapsibleContext, setCollapsibleContext] = createContext<CollapsibleContext>();
