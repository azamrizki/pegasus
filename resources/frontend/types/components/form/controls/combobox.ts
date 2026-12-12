/**
 * define types
 */

/** a group of items, as base-ui's `items` prop accepts them (`{ value, items }`) */
export interface ComboboxItemGroup<Item = unknown> {
    items: readonly Item[];
    [key: string]: unknown;
}

/** base-ui's `filter` prop: true keeps the item for the query */
export type ComboboxFilter = (item: unknown, query: string, itemToString?: (item: unknown) => string) => boolean;

/** why the open state, the input or the value changed (a subset of base-ui's reasons) */
export type ComboboxChangeReason =
    | 'input-change'
    | 'input-clear'
    | 'input-press'
    | 'trigger-press'
    | 'item-press'
    | 'clear-press'
    | 'chip-remove-press'
    | 'list-navigation'
    | 'escape-key'
    | 'outside-press'
    | 'focus-out'
    | 'close-press'
    | 'none';

/** a box holding an element, like a React ref (see useComboboxAnchor) */
export interface ComboboxAnchorRef {
    current: HTMLElement | null;
}
