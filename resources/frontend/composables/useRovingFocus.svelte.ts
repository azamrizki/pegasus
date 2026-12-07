/**
 * define import
 */
import type { Attachment } from 'svelte/attachments';
import type { Direction } from '@/frontend/components/ui/direction';

import { untrack } from 'svelte';

/**
 * define types
 */
export type Orientation = 'horizontal' | 'vertical';

type FocusIntent = 'first' | 'last' | 'prev' | 'next';

export interface RovingFocusGroupOptions {
    /** arrow keys of the other axis are ignored; undefined handles both axes */
    orientation?: () => Orientation | undefined;
    /** reading direction; 'rtl' swaps ArrowLeft and ArrowRight */
    dir?: () => Direction;
    /** wrap from the last item to the first and back (Radix default: true) */
    loop?: () => boolean;
}

export interface RovingFocusItemOptions {
    /** stable unique id ($props.id()) */
    id: string;
    /** false for disabled items: they are skipped and can't become the tab stop */
    focusable: () => boolean;
    /** the selected/pressed/checked item, focused first when the group is tabbed into */
    active: () => boolean;
}

/**
 * define variable
 */
const FOCUS_INTENT: Record<string, FocusIntent> = {
    ArrowLeft: 'prev',
    ArrowUp: 'prev',
    ArrowRight: 'next',
    ArrowDown: 'next',
    PageUp: 'first',
    Home: 'first',
    PageDown: 'last',
    End: 'last',
};

/**
 * map a key to a focus move, honouring orientation and reading direction (Radix getFocusIntent)
 */
export function getFocusIntent(
    event: KeyboardEvent,
    orientation?: Orientation,
    dir: Direction = 'ltr',
): FocusIntent | undefined {
    let key = event.key;
    if (dir === 'rtl') key = key === 'ArrowLeft' ? 'ArrowRight' : key === 'ArrowRight' ? 'ArrowLeft' : key;
    if (orientation === 'vertical' && (key === 'ArrowLeft' || key === 'ArrowRight')) return undefined;
    if (orientation === 'horizontal' && (key === 'ArrowUp' || key === 'ArrowDown')) return undefined;
    return FOCUS_INTENT[key];
}

/**
 * focus the first candidate that accepts focus
 */
export function focusFirst(candidates: HTMLElement[], preventScroll = false) {
    const previous = document.activeElement;
    for (const candidate of candidates) {
        if (candidate === previous) return;
        candidate.focus({ preventScroll });
        if (document.activeElement !== previous) return;
    }
}

/**
 * sort nodes in document order
 */
function byDocumentPosition(a: { node: HTMLElement | null }, b: { node: HTMLElement | null }): number {
    if (!a.node || !b.node) return 0;
    return a.node.compareDocumentPosition(b.node) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
}

/**
 * RovingFocusItem — one focusable member of a RovingFocusGroup.
 *
 * Put `tabindex={item.tabIndex}` and `data-orientation={group.orientation}` on the element, attach it
 * with `{@attach item.attach}`, and call `item.onmousedown`, `item.onfocus` and `item.onkeydown` from the
 * element's handlers (after the consumer's own handler, skipping when it called preventDefault).
 */
export class RovingFocusItem {
    readonly id: string;
    node = $state.raw<HTMLElement | null>(null);
    #group: RovingFocusGroup;
    #options: RovingFocusItemOptions;

    constructor(group: RovingFocusGroup, options: RovingFocusItemOptions) {
        this.#group = group;
        this.#options = options;
        this.id = options.id;
    }

    get focusable(): boolean {
        return this.#options.focusable();
    }

    get active(): boolean {
        return this.#options.active();
    }

    /**
     * 0 for the group's current tab stop, -1 for every other item
     */
    get tabIndex(): 0 | -1 {
        return this.#group.currentTabStopId === this.id ? 0 : -1;
    }

    /**
     * Attachment that registers the element with its group.
     */
    readonly attach: Attachment<HTMLElement> = (node) => {
        this.node = node;
        return this.#group.register(this);
    };

    /**
     * a click makes the item the tab stop; disabled items must not take focus
     */
    readonly onmousedown = (event: MouseEvent) => {
        if (!this.focusable) event.preventDefault();
        else this.#group.currentTabStopId = this.id;
    };

    /**
     * any focus makes the item the tab stop
     */
    readonly onfocus = () => {
        this.#group.currentTabStopId = this.id;
    };

    /**
     * arrows move to the previous/next item, Home/PageUp to the first, End/PageDown to the last
     */
    readonly onkeydown = (event: KeyboardEvent) => {
        if (event.key === 'Tab' && event.shiftKey) {
            this.#group.tabBackOut();
            return;
        }
        if (event.target !== event.currentTarget) return;
        const intent = getFocusIntent(event, this.#group.orientation, this.#group.dir);
        if (intent === undefined) return;
        if (event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
        event.preventDefault();
        let candidates = this.#group
            .getItems()
            .filter((item) => item.focusable)
            .map((item) => item.node as HTMLElement);
        if (intent === 'last') candidates.reverse();
        else if (intent === 'prev' || intent === 'next') {
            if (intent === 'prev') candidates.reverse();
            const index = candidates.indexOf(event.currentTarget as HTMLElement);
            candidates = this.#group.loop
                ? [...candidates.slice(index + 1), ...candidates.slice(0, index + 1)]
                : candidates.slice(index + 1);
        }
        /** focus after the keydown is done, so a focus-triggered click (RadioGroup) doesn't see this key */
        setTimeout(() => focusFirst(candidates));
    };
}

/**
 * RovingFocusGroup — Radix's roving tabindex: one Tab stop for the whole group, arrow keys move inside it.
 *
 * Spread `group.rootProps` on the group element, add `style:outline="none"`, and call `group.onmousedown`, `group.onfocus` and
 * `group.onblur` from its handlers. While no item has been focused yet, the root itself is the tab stop
 * and forwards focus to the active item, else the last focused item, else the first focusable one.
 */
export class RovingFocusGroup {
    #options: RovingFocusGroupOptions;
    #items = $state.raw<RovingFocusItem[]>([]);
    #tabbingBackOut = $state(false);
    #clickFocus = false;

    /**
     * id of the item that currently has tabindex 0 (null until one is focused)
     */
    currentTabStopId = $state<string | null>(null);

    constructor(options: RovingFocusGroupOptions = {}) {
        this.#options = options;
    }

    get orientation(): Orientation | undefined {
        return this.#options.orientation?.();
    }

    get dir(): Direction {
        return this.#options.dir?.() ?? 'ltr';
    }

    get loop(): boolean {
        return this.#options.loop?.() ?? true;
    }

    /**
     * tabindex of the root: skipped while tabbing back out, or when no item can take focus
     */
    readonly tabIndex = $derived(this.#tabbingBackOut || !this.#items.some((item) => item.focusable) ? -1 : 0);

    /**
     * attributes for the root element (Radix also sets `outline: none` on it: use `style:outline="none"`)
     */
    get rootProps() {
        return { tabindex: this.tabIndex, 'data-orientation': this.orientation };
    }

    /**
     * create an item of this group; call it during the item component's init
     */
    item(options: RovingFocusItemOptions): RovingFocusItem {
        return new RovingFocusItem(this, options);
    }

    /**
     * add an item; returns its removal
     */
    register(item: RovingFocusItem): () => void {
        untrack(() => (this.#items = [...this.#items, item]));
        return () => {
            untrack(() => {
                this.#items = this.#items.filter((other) => other !== item);
                if (this.currentTabStopId === item.id) this.currentTabStopId = null;
            });
        };
    }

    /**
     * registered items in document order
     */
    getItems(): RovingFocusItem[] {
        return this.#items.filter((item) => item.node).sort(byDocumentPosition);
    }

    /**
     * Shift+Tab from an item: drop the root out of the tab order until focus leaves the group
     */
    tabBackOut() {
        this.#tabbingBackOut = true;
    }

    /**
     * remember a pointer focus, which must not trigger the entry focus
     */
    readonly onmousedown = () => {
        this.#clickFocus = true;
    };

    /**
     * keyboard focus on the root moves to the active, current or first focusable item
     */
    readonly onfocus = (event: FocusEvent) => {
        const isKeyboardFocus = !this.#clickFocus;
        if (event.target === event.currentTarget && isKeyboardFocus && !this.#tabbingBackOut) {
            const items = this.getItems().filter((item) => item.focusable);
            const active = items.find((item) => item.active);
            const current = items.find((item) => item.id === this.currentTabStopId);
            const candidates = [active, current, ...items]
                .filter((item) => item !== undefined)
                .map((item) => item.node as HTMLElement);
            focusFirst(candidates);
        }
        this.#clickFocus = false;
    };

    /**
     * focus left the root: it is a tab stop again
     */
    readonly onblur = () => {
        this.#tabbingBackOut = false;
    };
}

/**
 * Create a roving focus group (getters keep the options reactive). Call it during the root's init and
 * share it with the items through the component's context.
 *
 * @example
 * const group = useRovingFocus({ orientation: () => orientation, dir: () => dir, loop: () => loop });
 * const item = group.item({ id: $props.id(), focusable: () => !disabled, active: () => pressed });
 */
export function useRovingFocus(options?: RovingFocusGroupOptions): RovingFocusGroup {
    return new RovingFocusGroup(options);
}
