/**
 * define import
 */
import type { Attachment } from 'svelte/attachments';

import { untrack } from 'svelte';
import { Presence } from '@/frontend/components/core/composables/usePresence.svelte';

/**
 * CollapsibleContent — Radix's CollapsibleContentImpl behaviour, shared by Collapsible and Accordion.
 *
 * The content element stays in the DOM: render it with `hidden={!content.isPresent}`, its children only
 * while `content.isPresent`, attach it with `{@attach content.attach}`, and expose `content.height` /
 * `content.width` as `--radix-collapsible-content-height|width` (px) for tw-animate-css's
 * collapsible-* / accordion-* keyframes. On every open/close the element is measured at its full size
 * with animations blocked, then its animation is restored, so the keyframes run from/to the real size
 * and the closing content stays mounted until the animation ends. An element that is open on first
 * render skips its opening animation, like Radix.
 */
export class CollapsibleContent {
    #presence: Presence;
    #mountAnimationPrevented: boolean;
    #originalStyles: { transitionDuration: string; animationName: string } | null = null;
    #height = $state<number | undefined>();
    #width = $state<number | undefined>();

    constructor(open: () => boolean) {
        this.#mountAnimationPrevented = untrack(open);
        this.#presence = new Presence(open, { onUpdate: (node) => this.#measure(node) });
    }

    /**
     * true while the content is open or playing its closing animation
     */
    get isPresent(): boolean {
        return this.#presence.isPresent;
    }

    /**
     * full height in px measured at the last open/close (undefined when 0)
     */
    get height(): number | undefined {
        return this.#height;
    }

    /**
     * full width in px measured at the last open/close (undefined when 0)
     */
    get width(): number | undefined {
        return this.#width;
    }

    /**
     * Attachment for the content element; lets animations run from the frame after mount.
     */
    readonly attach: Attachment<HTMLElement> = (node) => {
        const frame = requestAnimationFrame(() => (this.#mountAnimationPrevented = false));
        const detach = this.#presence.attach(node);
        return () => {
            cancelAnimationFrame(frame);
            detach?.();
        };
    };

    /**
     * measure the full size with animations blocked, then restore them unless this is the first render
     *
     * The size is state because the template binds it to the CSS variables; it is written here, after the
     * DOM update, since the size only exists once the children are rendered.
     */
    #measure(node: HTMLElement) {
        this.#originalStyles ??= {
            transitionDuration: node.style.transitionDuration,
            animationName: node.style.animationName,
        };
        node.style.transitionDuration = '0s';
        node.style.animationName = 'none';
        const rect = node.getBoundingClientRect();
        this.#height = rect.height || undefined;
        this.#width = rect.width || undefined;
        if (!this.#mountAnimationPrevented) {
            node.style.transitionDuration = this.#originalStyles.transitionDuration;
            node.style.animationName = this.#originalStyles.animationName;
        }
    }
}

/**
 * Create the shared collapsible-content behaviour for `open` (a getter). Call it during component init.
 */
export function useCollapsibleContent(open: () => boolean): CollapsibleContent {
    return new CollapsibleContent(open);
}
