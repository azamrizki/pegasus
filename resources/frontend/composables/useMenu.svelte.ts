/**
 * define import
 */
import type { Direction } from '@/frontend/components/ui/direction';

/**
 * define types
 */
export type CheckedState = boolean | 'indeterminate';

export interface Point {
    x: number;
    y: number;
}

export interface GraceIntent {
    area: Point[];
    side: 'left' | 'right';
}

export interface MenuItemRecord {
    id: string;
    node: HTMLElement;
    disabled: () => boolean;
    textValue: () => string | undefined;
}

/**
 * define variable
 */
export const SELECTION_KEYS = ['Enter', ' '];
export const FIRST_KEYS = ['ArrowDown', 'PageUp', 'Home'];
export const LAST_KEYS = ['ArrowUp', 'PageDown', 'End'];
export const FIRST_LAST_KEYS = [...FIRST_KEYS, ...LAST_KEYS];
export const SUB_OPEN_KEYS: Record<Direction, string[]> = {
    ltr: [...SELECTION_KEYS, 'ArrowRight'],
    rtl: [...SELECTION_KEYS, 'ArrowLeft'],
};
export const SUB_CLOSE_KEYS: Record<Direction, string[]> = { ltr: ['ArrowLeft'], rtl: ['ArrowRight'] };
export const ITEM_SELECT = 'menu.itemSelect';

/**
 * Radix's composeEventHandlers: the consumer's handler first, ours after it unless it called preventDefault
 */
export function composeEventHandlers<E extends Event>(
    original: ((event: E) => void) | null | undefined,
    ours: (event: E) => void,
    { checkForDefaultPrevented = true } = {},
): (event: E) => void {
    return (event) => {
        original?.(event);
        if (!checkForDefaultPrevented || !event.defaultPrevented) ours(event);
    };
}

/**
 * run a pointer handler for the mouse only (Radix whenMouse)
 */
export function whenMouse<E extends PointerEvent>(handler: (event: E) => void): (event: E) => void {
    return (event) => {
        if (event.pointerType === 'mouse') handler(event);
    };
}

/**
 * run a pointer handler for touch and pen only (Radix whenTouchOrPen)
 */
export function whenTouchOrPen<E extends PointerEvent>(handler: (event: E) => void): (event: E) => void {
    return (event) => {
        if (event.pointerType !== 'mouse') handler(event);
    };
}

/**
 * data-state of a checkbox/radio item and of its indicator
 */
export function getCheckedState(checked: CheckedState): 'checked' | 'unchecked' | 'indeterminate' {
    return checked === 'indeterminate' ? 'indeterminate' : checked ? 'checked' : 'unchecked';
}

/**
 * focus the first candidate that accepts focus (stops at the one already focused)
 */
export function focusFirst(candidates: (HTMLElement | null | undefined)[], { preventScroll = false } = {}) {
    const previous = document.activeElement;
    for (const candidate of candidates) {
        if (!candidate) continue;
        if (candidate === previous) return;
        candidate.focus({ preventScroll });
        if (document.activeElement !== previous) return;
    }
}

/**
 * rotate an array so it starts at `startIndex`
 */
export function wrapArray<T>(array: T[], startIndex: number): T[] {
    return array.map((_, index) => array[(startIndex + index) % array.length]);
}

/**
 * Radix's typeahead match: repeated characters cycle through items starting with that character
 */
function getNextMatch(values: string[], search: string, currentMatch?: string): string | undefined {
    const isRepeated = search.length > 1 && Array.from(search).every((char) => char === search[0]);
    const normalizedSearch = isRepeated ? search[0] : search;
    const currentMatchIndex = currentMatch ? values.indexOf(currentMatch) : -1;
    let wrappedValues = wrapArray(values, Math.max(currentMatchIndex, 0));
    if (normalizedSearch.length === 1) wrappedValues = wrappedValues.filter((value) => value !== currentMatch);
    const nextMatch = wrappedValues.find((value) => value.toLowerCase().startsWith(normalizedSearch.toLowerCase()));
    return nextMatch !== currentMatch ? nextMatch : undefined;
}

/**
 * ray casting point-in-polygon test
 */
function isPointInPolygon(point: Point, polygon: Point[]): boolean {
    const { x, y } = point;
    let inside = false;
    for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        const xi = polygon[i].x;
        const yi = polygon[i].y;
        const xj = polygon[j].x;
        const yj = polygon[j].y;
        const intersect = yi > y !== yj > y && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi;
        if (intersect) inside = !inside;
    }
    return inside;
}

/**
 * sort records in document order
 */
function byDocumentPosition(a: MenuItemRecord, b: MenuItemRecord): number {
    return a.node.compareDocumentPosition(b.node) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
}

/**
 * MenuContentState — what Radix's MenuContentImpl shares with its items: the item collection, the roving
 * tab stop, typeahead, and the pointer grace area that keeps a submenu open while the pointer travels to it.
 *
 * One instance per menu content (root or sub), created by MenuContentImpl and read by the items through
 * the menu content context.
 */
export class MenuContentState {
    /** the item that has tabindex 0 (Radix's currentTabStopId); null when the pointer left the items */
    currentItemId = $state<string | null>(null);
    /** the content element (role=menu) */
    content: HTMLElement | null = null;
    /** typeahead buffer, cleared one second after the last key */
    search = '';
    /** set while a pointer grace area is active; cleared after 300 ms */
    pointerGraceTimer = 0;

    #items: MenuItemRecord[] = [];
    #searchTimer = 0;
    #graceIntent: GraceIntent | null = null;
    #pointerDir: 'left' | 'right' = 'right';
    #lastPointerX = 0;

    /**
     * add an item to the collection; returns its removal
     */
    register(record: MenuItemRecord): () => void {
        this.#items.push(record);
        return () => {
            this.#items = this.#items.filter((item) => item !== record);
            if (this.currentItemId === record.id) this.currentItemId = null;
        };
    }

    /**
     * registered items still in the document, in document order
     */
    getItems(): MenuItemRecord[] {
        return this.#items.filter((item) => item.node.isConnected).sort(byDocumentPosition);
    }

    /**
     * the focusable (not disabled) item elements, in document order
     */
    getCandidates(): HTMLElement[] {
        return this.getItems()
            .filter((item) => !item.disabled())
            .map((item) => item.node);
    }

    /**
     * typeahead: move focus to the next item whose text starts with what was typed
     */
    handleTypeaheadSearch(key: string) {
        const search = this.search + key;
        const items = this.getItems().filter((item) => !item.disabled());
        const textOf = (item: MenuItemRecord) => item.textValue() ?? (item.node.textContent ?? '').trim();
        const currentMatch = items.find((item) => item.node === document.activeElement);
        const values = items.map(textOf);
        const nextMatch = getNextMatch(values, search, currentMatch ? textOf(currentMatch) : undefined);
        const newItem = items.find((item) => textOf(item) === nextMatch)?.node;
        this.#updateSearch(search);
        if (newItem) setTimeout(() => newItem.focus());
    }

    /**
     * store the typeahead buffer and restart its one-second reset
     */
    #updateSearch(value: string) {
        this.search = value;
        window.clearTimeout(this.#searchTimer);
        if (value !== '') this.#searchTimer = window.setTimeout(() => this.#updateSearch(''), 1000);
    }

    /**
     * forget the typeahead buffer (focus left the content, or it unmounted)
     */
    clearSearch() {
        window.clearTimeout(this.#searchTimer);
        this.search = '';
    }

    /**
     * remember the pointer's horizontal direction, used to tell whether it heads for a submenu
     */
    trackPointer(event: PointerEvent) {
        const target = event.target as Node;
        const content = event.currentTarget as HTMLElement;
        if (content.contains(target) && this.#lastPointerX !== event.clientX) {
            this.#pointerDir = event.clientX > this.#lastPointerX ? 'right' : 'left';
            this.#lastPointerX = event.clientX;
        }
    }

    /**
     * the pointer moves towards the open submenu, inside the triangle between it and the trigger
     */
    isPointerMovingToSubmenu(event: PointerEvent): boolean {
        const intent = this.#graceIntent;
        const isMovingTowards = this.#pointerDir === intent?.side;
        return isMovingTowards && !!intent && isPointInPolygon({ x: event.clientX, y: event.clientY }, intent.area);
    }

    /**
     * set or clear the grace area (MenuSubTrigger on pointer leave)
     */
    setGraceIntent(intent: GraceIntent | null) {
        this.#graceIntent = intent;
    }

    /**
     * the pointer entered an item: ignored while it travels to a submenu
     */
    onItemEnter(event: PointerEvent) {
        if (this.isPointerMovingToSubmenu(event)) event.preventDefault();
    }

    /**
     * the pointer left an item: the content takes focus back and no item stays highlighted
     */
    onItemLeave(event: PointerEvent) {
        if (this.isPointerMovingToSubmenu(event)) return;
        this.content?.focus();
        this.currentItemId = null;
    }

    /**
     * the pointer left a submenu trigger whose submenu isn't open yet
     */
    onTriggerLeave(event: PointerEvent) {
        if (this.isPointerMovingToSubmenu(event)) event.preventDefault();
    }

    /**
     * stop every timer (content unmount)
     */
    destroy() {
        this.clearSearch();
        window.clearTimeout(this.pointerGraceTimer);
    }
}

/**
 * Radix's re-namespaced content variables for one menu component (`dropdown-menu`, `context-menu`, `menubar`)
 */
export function menuCssVars(name: string): string {
    return [
        `--radix-${name}-content-transform-origin: var(--radix-popper-transform-origin)`,
        `--radix-${name}-content-available-width: var(--radix-popper-available-width)`,
        `--radix-${name}-content-available-height: var(--radix-popper-available-height)`,
        `--radix-${name}-trigger-width: var(--radix-popper-anchor-width)`,
        `--radix-${name}-trigger-height: var(--radix-popper-anchor-height)`,
    ].join('; ');
}
