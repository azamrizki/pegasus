/**
 * define import
 */
import type { Popper } from '@/frontend/lib/core/composables/usePopper.svelte';
import type { ComboboxChangeReason } from '@/frontend/types/components/form/controls/combobox';

import { createContext } from 'svelte';

/**
 * define types
 */

/** a rendered item, registered with the root in document order (base-ui's composite list entry) */
export interface ComboboxItemRecord {
    readonly node: HTMLElement;
    readonly value: unknown;
    readonly disabled: boolean;
}

/** a rendered chip, registered with its ComboboxChips in document order */
export interface ComboboxChipRecord {
    readonly node: HTMLElement;
}

export interface ComboboxContext {
    readonly id: string;
    readonly listId: string;
    readonly popper: Popper;
    readonly open: boolean;
    readonly multiple: boolean;
    readonly disabled: boolean;
    readonly readOnly: boolean;
    readonly required: boolean;
    readonly name: string | undefined;
    readonly form: string | undefined;
    readonly openOnInputClick: boolean;
    readonly autoHighlight: boolean;
    readonly highlightItemOnHover: boolean;
    /** the selected value (an array when `multiple`) */
    readonly value: unknown;
    readonly inputValue: string;
    readonly hasSelectedValue: boolean;
    /** the `items` prop after filtering (groups keep their shape); empty without `items` */
    readonly filteredItems: readonly unknown[];
    readonly hasItems: boolean;
    /** base-ui's `useListEmpty`: the filtered `items` are empty (always true without `items`) */
    readonly listEmpty: boolean;
    /** index of the highlighted item among the registered ones */
    readonly highlightedIndex: number | null;
    /** registered items in document order (reactive) */
    readonly items: ComboboxItemRecord[];
    /** side the popup was placed on while it is mounted, else null */
    readonly popupSide: string | null;
    /** the popup is rendered (open, or playing its exit animation) */
    mounted: boolean;
    inputElement: HTMLInputElement | null;
    inputGroupElement: HTMLElement | null;
    triggerElement: HTMLElement | null;
    clearElement: HTMLElement | null;
    chipsElement: HTMLElement | null;
    listElement: HTMLElement | null;
    popupElement: HTMLElement | null;
    /** the input is rendered inside the popup (the trigger is then the combobox) */
    inputInsidePopup: boolean;
    /** the item a pointer went down on (an item press that started elsewhere selects on mouseup) */
    pointerDownItem: HTMLElement | null;
    setOpen: (open: boolean, reason: ComboboxChangeReason, highlight?: 'first' | 'last') => void;
    setInputValue: (value: string, reason: ComboboxChangeReason, event?: Event) => void;
    setValue: (value: unknown, reason: ComboboxChangeReason) => void;
    /** an item was pressed or Enter hit the highlighted one */
    select: (value: unknown) => void;
    isSelected: (value: unknown) => boolean;
    /** move the highlight; `scroll` brings the item into view (keyboard navigation) */
    highlight: (index: number | null, scroll?: boolean) => void;
    /** list navigation keys (ArrowUp/ArrowDown, Enter) from the input or the trigger */
    navigate: (event: KeyboardEvent) => void;
    label: (value: unknown) => string;
    register: (record: ComboboxItemRecord) => () => void;
    /** the popup finished unmounting: reset the query like base-ui's close cleanup */
    onPopupUnmount: () => void;
}

export interface ComboboxGroupContext {
    readonly items: readonly unknown[] | undefined;
    labelId: string | undefined;
}

export interface ComboboxChipsContext {
    readonly chips: ComboboxChipRecord[];
    register: (record: ComboboxChipRecord) => () => void;
}

export interface ComboboxItemContext {
    readonly selected: boolean;
}

/**
 * define export
 */
export const [getComboboxContext, setComboboxContext] = createContext<ComboboxContext>();
export const [getComboboxGroupContext, setComboboxGroupContext, hasComboboxGroupContext] =
    createContext<ComboboxGroupContext>();
export const [getComboboxChipsContext, setComboboxChipsContext, hasComboboxChipsContext] =
    createContext<ComboboxChipsContext>();
export const [getComboboxChipContext, setComboboxChipContext] = createContext<{ readonly index: number }>();
export const [getComboboxItemContext, setComboboxItemContext] = createContext<ComboboxItemContext>();
/** set by ComboboxContent: an input rendered inside it is the popup's own search field */
export const [getComboboxPopupContext, setComboboxPopupContext, hasComboboxPopupContext] = createContext<{
    readonly inside: true;
}>();
