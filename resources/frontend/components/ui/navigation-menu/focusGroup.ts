/**
 * define import
 */
import type { Attachment } from 'svelte/attachments';
import type { Direction } from '@/frontend/components/ui/direction';

import { focusFirst } from './utils';

/**
 * define variable
 */
const ARROW_KEYS = ['ArrowRight', 'ArrowLeft', 'ArrowUp', 'ArrowDown'];

/**
 * FocusGroup — Radix NavigationMenu's own focus group: every item stays a Tab stop (no roving tabindex),
 * arrow keys move to the previous/next item without wrapping, Home/End to the first/last. The List and each
 * Content are a group; triggers and links are its items.
 */
export class FocusGroup {
    #items = new Set<HTMLElement>();
    #dir: () => Direction;

    constructor(dir: () => Direction) {
        this.#dir = dir;
    }

    /**
     * Attachment that registers an item element with the group.
     */
    readonly item: Attachment<HTMLElement> = (node) => {
        this.#items.add(node);
        return () => {
            this.#items.delete(node);
        };
    };

    /**
     * items in document order
     */
    getItems(): HTMLElement[] {
        return [...this.#items].sort((a, b) =>
            a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1,
        );
    }

    /**
     * FocusGroupItem's keydown: runs after the item's own handler unless that one called preventDefault
     */
    onkeydown(event: KeyboardEvent) {
        if (!['Home', 'End', ...ARROW_KEYS].includes(event.key)) return;
        let candidates = this.getItems();
        const prevItemKey = this.#dir() === 'rtl' ? 'ArrowRight' : 'ArrowLeft';
        if ([prevItemKey, 'ArrowUp', 'End'].includes(event.key)) candidates.reverse();
        if (ARROW_KEYS.includes(event.key)) {
            const index = candidates.indexOf(event.currentTarget as HTMLElement);
            candidates = candidates.slice(index + 1);
        }
        setTimeout(() => focusFirst(candidates));
        event.preventDefault();
    }
}
