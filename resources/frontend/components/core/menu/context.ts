/**
 * define import
 */
import type { Direction } from '@/frontend/components/ui/direction';
import type { CheckedState, MenuContentState } from '@/frontend/components/core/composables/useMenu.svelte';
import type { Popper } from '@/frontend/components/core/composables/usePopper.svelte';

import { createContext } from 'svelte';

/**
 * define types
 */
export interface MenuRootContext {
    readonly dir: Direction;
    readonly modal: boolean;
    /** the last interaction was a key press (Radix's isUsingKeyboardRef) */
    readonly isUsingKeyboard: boolean;
    /** close the whole menu, submenus included */
    onClose: () => void;
}

/** one menu level: the root menu, or a submenu */
export interface MenuContext {
    readonly open: boolean;
    readonly popper: Popper;
    /** the level's content element (role=menu) while mounted */
    content: HTMLElement | null;
    setOpen: (open: boolean) => void;
}

export interface MenuSubContext {
    readonly contentId: string;
    readonly triggerId: string;
    trigger: HTMLElement | null;
}

export interface MenuContentContext {
    readonly state: MenuContentState;
    /** arrow keys wrap from the last item to the first and back */
    readonly loop: boolean;
    /** hands a keydown from a submenu to this content's own handler, like React's bubbling through portals */
    bubbleKeyDown: (event: KeyboardEvent) => void;
}

export interface MenuRadioGroupContext {
    readonly value: string | undefined;
    onValueChange: (value: string) => void;
}

export interface MenuItemIndicatorContext {
    readonly checked: CheckedState;
}

/**
 * define export
 */
export const [getMenuRootContext, setMenuRootContext] = createContext<MenuRootContext>();
export const [getMenuContext, setMenuContext] = createContext<MenuContext>();
export const [getMenuSubContext, setMenuSubContext] = createContext<MenuSubContext>();
export const [getMenuContentContext, setMenuContentContext, hasMenuContentContext] =
    createContext<MenuContentContext>();
export const [getMenuRadioGroupContext, setMenuRadioGroupContext, hasMenuRadioGroupContext] =
    createContext<MenuRadioGroupContext>();
export const [getMenuItemIndicatorContext, setMenuItemIndicatorContext] = createContext<MenuItemIndicatorContext>();
