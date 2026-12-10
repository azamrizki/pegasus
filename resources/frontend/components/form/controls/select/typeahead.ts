/**
 * define import
 */
import { wrapArray } from '@/frontend/components/core/composables/useMenu.svelte';

/**
 * define types
 */
export interface Typeahead {
    /** the current buffer ('' when not typing ahead) */
    readonly search: string;
    /** add a key to the buffer and run the search; the buffer resets one second after the last key */
    handle: (key: string) => void;
    reset: () => void;
}

/**
 * Radix Select's useTypeaheadSearch: a one-second buffer of typed characters
 */
export function createTypeahead(onSearchChange: (search: string) => void): Typeahead {
    let search = '';
    let timer = 0;

    /** store the buffer and restart its reset timer */
    const update = (value: string) => {
        search = value;
        clearTimeout(timer);
        if (value !== '') timer = window.setTimeout(() => update(''), 1000);
    };

    return {
        get search() {
            return search;
        },
        handle: (key) => {
            const next = search + key;
            onSearchChange(next);
            update(next);
        },
        reset: () => {
            search = '';
            clearTimeout(timer);
        },
    };
}

/**
 * Radix Select's findNextItem: repeated characters cycle through the items starting with that character,
 * the search always looks forward from the current item
 */
export function findNextItem<T extends { textValue: string }>(
    items: T[],
    search: string,
    currentItem?: T,
): T | undefined {
    const isRepeated = search.length > 1 && Array.from(search).every((char) => char === search[0]);
    const normalizedSearch = isRepeated ? search[0] : search;
    const currentItemIndex = currentItem ? items.indexOf(currentItem) : -1;
    let wrappedItems = wrapArray(items, Math.max(currentItemIndex, 0));
    if (normalizedSearch.length === 1) wrappedItems = wrappedItems.filter((item) => item !== currentItem);
    const nextItem = wrappedItems.find((item) =>
        item.textValue.toLowerCase().startsWith(normalizedSearch.toLowerCase()),
    );
    return nextItem !== currentItem ? nextItem : undefined;
}

/**
 * true when the trigger shows the placeholder (no value, or the empty "clear" value)
 */
export function shouldShowPlaceholder(value: string | undefined): boolean {
    return value === '' || value === undefined;
}
