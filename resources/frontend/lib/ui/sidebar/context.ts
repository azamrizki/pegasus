/**
 * define import
 */
import type { SidebarState } from '@/frontend/types/components/ui/sidebar';

import { createContext } from 'svelte';

/**
 * define types
 *
 * shadcn's SidebarContextProps. The fields are getters on a reactive object: read them through the object
 * (`sidebar.isMobile`), since destructuring would freeze their current value.
 */
export interface SidebarContext {
    readonly state: SidebarState;
    readonly open: boolean;
    setOpen: (open: boolean) => void;
    readonly openMobile: boolean;
    setOpenMobile: (open: boolean) => void;
    readonly isMobile: boolean;
    toggleSidebar: () => void;
}

/**
 * define variable
 */
export const SIDEBAR_COOKIE_NAME = 'sidebar_state';
export const SIDEBAR_COOKIE_MAX_AGE = 60 * 60 * 24 * 7;
export const SIDEBAR_WIDTH = '16rem';
export const SIDEBAR_WIDTH_MOBILE = '18rem';
export const SIDEBAR_WIDTH_ICON = '3rem';
export const SIDEBAR_KEYBOARD_SHORTCUT = 'mod+b';

/**
 * define export
 */
export const [getSidebarContext, setSidebarContext] = createContext<SidebarContext>();

/**
 * shadcn's useSidebar(): the state of the nearest SidebarProvider (call it during component init)
 */
export function useSidebar(): SidebarContext {
    return getSidebarContext();
}
