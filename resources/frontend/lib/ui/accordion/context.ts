/**
 * define import
 */
import type { Direction } from '@/frontend/components/ui/direction';

import { createContext } from 'svelte';

/**
 * define types
 */
export type AccordionOrientation = 'horizontal' | 'vertical';

export interface AccordionContext {
    readonly collapsible: boolean;
    readonly disabled: boolean;
    readonly orientation: AccordionOrientation;
    readonly dir: Direction;
    isOpen: (value: string) => boolean;
    onItemOpen: (value: string) => void;
    onItemClose: (value: string) => void;
    registerTrigger: (node: HTMLButtonElement) => () => void;
}

export interface AccordionItemContext {
    readonly open: boolean;
    readonly disabled: boolean;
    readonly triggerId: string;
    readonly contentId: string;
    toggle: () => void;
}

/**
 * define export
 */
export const [getAccordionContext, setAccordionContext] = createContext<AccordionContext>();
export const [getAccordionItemContext, setAccordionItemContext] = createContext<AccordionItemContext>();
