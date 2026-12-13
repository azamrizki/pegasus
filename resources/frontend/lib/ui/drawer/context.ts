/**
 * define import
 */
import type { DrawerDirection } from '@/frontend/types/components/ui/drawer';

import { createContext } from 'svelte';

/**
 * define types
 *
 * The Radix Dialog part (open, ids, trigger) plus vaul's drag handlers, which the content and the overlay
 * forward their pointer events to.
 */
export interface DrawerContext {
    readonly open: boolean;
    readonly modal: boolean;
    readonly direction: DrawerDirection;
    readonly dismissible: boolean;
    readonly handleOnly: boolean;
    readonly autoFocus: boolean;
    /** false while a `defaultOpen` drawer shows its first frame: vaul skips the slide-in then */
    readonly shouldAnimate: boolean;
    readonly contentId: string;
    readonly titleId: string;
    readonly descriptionId: string;
    /** the trigger element: focus returns there when the drawer closes */
    trigger: HTMLElement | null;
    /** the drawer content and the overlay, moved by the drag */
    drawer: HTMLElement | null;
    overlay: HTMLElement | null;
    setOpen: (open: boolean) => void;
    onPress: (event: PointerEvent) => void;
    onDrag: (event: PointerEvent) => void;
    onRelease: (event: PointerEvent | MouseEvent | null) => void;
}

/**
 * define export
 */
export const [getDrawerContext, setDrawerContext] = createContext<DrawerContext>();
