/**
 * define import
 */
import type { Direction } from '@/frontend/components/ui/direction';
import type { RovingFocusGroup } from '@/frontend/components/core/composables/useRovingFocus.svelte';

import { createContext } from 'svelte';

/**
 * define types
 */
export interface MenubarContext {
    /** value of the open menu ('' when none is open) */
    readonly value: string;
    readonly dir: Direction;
    readonly loop: boolean;
    /** roving focus over the triggers; the tab stop id of a trigger is its menu's value */
    readonly group: RovingFocusGroup;
    onMenuOpen: (value: string) => void;
    onMenuClose: () => void;
    onMenuToggle: (value: string) => void;
}

export interface MenubarMenuContext {
    readonly value: string;
    readonly triggerId: string;
    readonly contentId: string;
    trigger: HTMLElement | null;
    /** the menu was opened from its trigger with the keyboard: its first item takes focus */
    wasKeyboardTriggerOpen: boolean;
}

/**
 * define export
 */
export const [getMenubarContext, setMenubarContext] = createContext<MenubarContext>();
export const [getMenubarMenuContext, setMenubarMenuContext] = createContext<MenubarMenuContext>();
