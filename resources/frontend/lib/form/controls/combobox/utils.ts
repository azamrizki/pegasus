/**
 * define import
 */
import type { ComboboxItemGroup } from '@/frontend/types/components/form/controls/combobox';

/**
 * define types
 */
export interface CollatorFilter {
    contains: (item: unknown, query: string, itemToString?: (item: unknown) => string) => boolean;
}

/**
 * define variable
 *
 * base-ui's `visuallyHidden` styles for the form input and the screen-reader dismiss buttons.
 */
export const VISUALLY_HIDDEN =
    'clip-path: inset(50%); overflow: hidden; white-space: nowrap; border: 0px; padding: 0px; width: 1px; height: 1px; margin: -1px; position: fixed; top: 0px; left: 0px;';

let collatorFilter: CollatorFilter | null = null;

/**
 * base-ui's item label: `itemToStringLabel`, else an object's `label` or `value`, else the value itself
 */
export function stringifyAsLabel(item: unknown, itemToStringLabel?: (item: unknown) => string): string {
    if (itemToStringLabel && item != null) return itemToStringLabel(item) ?? '';
    if (item && typeof item === 'object') {
        const record = item as Record<string, unknown>;
        if ('label' in record && record.label != null) return String(record.label as string);
        if ('value' in record) return String(record.value as string);
    }
    return serialize(item);
}

/**
 * base-ui's form value of an item: `itemToStringValue`, else a `{ value, label }` object's value
 */
export function stringifyAsValue(item: unknown, itemToStringValue?: (item: unknown) => string): string {
    if (itemToStringValue && item != null) return itemToStringValue(item) ?? '';
    if (item && typeof item === 'object' && 'value' in item && 'label' in item) {
        return serialize((item as Record<string, unknown>).value);
    }
    return serialize(item);
}

/**
 * a value as text (base-ui's serializeValue)
 */
function serialize(value: unknown): string {
    if (value == null) return '';
    if (typeof value === 'string') return value;
    try {
        return JSON.stringify(value);
    } catch {
        return String(value as string);
    }
}

/**
 * the items are groups (`{ items: [...] }`)
 */
export function isGroupedItems(items: readonly unknown[] | undefined): items is readonly ComboboxItemGroup[] {
    const first = items?.[0];
    return typeof first === 'object' && first != null && Array.isArray((first as ComboboxItemGroup).items);
}

/**
 * the leaf items of a flat or grouped list
 */
export function flattenItems(items: readonly unknown[]): readonly unknown[] {
    return isGroupedItems(items) ? items.flatMap((group) => group.items) : items;
}

/**
 * base-ui's default filter: a locale-aware "contains" (case, accent and punctuation insensitive)
 */
export function getCollatorFilter(): CollatorFilter {
    if (collatorFilter) return collatorFilter;
    const collator = new Intl.Collator(undefined, { usage: 'search', sensitivity: 'base', ignorePunctuation: true });
    collatorFilter = {
        contains(item, query, itemToString) {
            if (!query) return true;
            const text = stringifyAsLabel(item, itemToString);
            for (let i = 0; i <= text.length - query.length; i += 1) {
                if (collator.compare(text.slice(i, i + query.length), query) === 0) return true;
            }
            return false;
        },
    };
    return collatorFilter;
}

/**
 * base-ui's compareItemEquality: nullish values compare by identity, the rest with the comparer
 */
export function itemEquals(
    itemValue: unknown,
    selectedValue: unknown,
    comparer: (item: unknown, value: unknown) => boolean,
): boolean {
    if (itemValue == null || selectedValue == null) return Object.is(itemValue, selectedValue);
    return comparer(itemValue, selectedValue);
}
