/**
 * define import
 */
import type { Snippet } from 'svelte';
import type { Direction } from '@/frontend/components/ui/direction';
import type { Popper } from '@/frontend/lib/core/composables/usePopper.svelte';
import type { SelectPosition } from '@/frontend/types/components/form/controls/select';

import { createContext } from 'svelte';

/**
 * define types
 */

/** what an item shares with the root (Radix's collection item data plus the parts Select reads) */
export interface SelectItemRecord {
    readonly value: string;
    readonly disabled: boolean;
    /** typeahead text: the `textValue` prop or the trimmed text of the item text */
    readonly textValue: string;
    /** text of the native <option> */
    readonly textContent: string;
    /** the item text content, rendered by SelectValue for the selected item */
    readonly text: Snippet | undefined;
    readonly node: HTMLElement;
    readonly textNode: HTMLElement | null;
}

export interface SelectUserSelection {
    value: string;
    hasConsumerStoppedPropagation: boolean;
}

export interface SelectContext {
    readonly open: boolean;
    readonly value: string | undefined;
    readonly disabled: boolean;
    readonly required: boolean | undefined;
    readonly dir: Direction;
    readonly contentId: string;
    readonly popper: Popper;
    /** registered items in document order (reactive) */
    readonly items: SelectItemRecord[];
    trigger: HTMLElement | null;
    valueNode: HTMLElement | null;
    /** where the pointer went down on the trigger, to ignore the pointerup that follows the opening */
    triggerPointerDownPos: { x: number; y: number } | null;
    /** the consumer stopped the event that made the selection (the change event then doesn't bubble) */
    hasConsumerStoppedPropagation: boolean;
    setOpen: (open: boolean) => void;
    setValue: (value: string) => void;
    onUserSelect: (value: string) => void;
    register: (record: SelectItemRecord) => () => void;
}

export interface SelectContentContext {
    /** false for the detached copy that keeps items mounted while the select is closed */
    readonly mounted: boolean;
    readonly position: SelectPosition;
    readonly content: HTMLElement | null;
    readonly viewport: HTMLElement | null;
    readonly selectedItem: SelectItemRecord | undefined;
    readonly isPositioned: boolean;
    /** the typeahead buffer of the open list */
    readonly search: string;
    /** item-aligned only: the fixed wrapper the viewport grows while scrolling */
    readonly contentWrapper: HTMLElement | null;
    readonly shouldExpandOnScroll: boolean;
    setViewport: (node: HTMLElement | null) => void;
    /** a scroll button's visibility check, run by the content once it is placed (before the first focus) */
    registerScrollButton: (update: () => void) => () => void;
    onScrollButtonChange: (node: HTMLElement) => void;
    onItemLeave: () => void;
}

export interface SelectGroupContext {
    readonly id: string;
}

/**
 * define export
 */
export const [getSelectContext, setSelectContext] = createContext<SelectContext>();
export const [getSelectContentContext, setSelectContentContext] = createContext<SelectContentContext>();
export const [getSelectGroupContext, setSelectGroupContext, hasSelectGroupContext] =
    createContext<SelectGroupContext>();
