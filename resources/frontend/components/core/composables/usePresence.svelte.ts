/**
 * define import
 */
import type { Attachment } from 'svelte/attachments';

import { untrack } from 'svelte';

/**
 * define types
 */
type PresenceState = 'mounted' | 'unmountSuspended' | 'unmounted';

export interface PresenceOptions {
    /**
     * Runs after the DOM reflects a change of `present`, `isPresent` or the attached node (and once on
     * mount), right before the exit animation is detected. Content that measures itself (Collapsible,
     * Accordion) does it here, so the check sees the animation it restored, like Radix's layout effects.
     */
    onUpdate?: (node: HTMLElement) => void;
}

/**
 * read the running CSS animation name of a node ('none' when there is none)
 */
function getAnimationName(node: HTMLElement): string {
    return getComputedStyle(node).animationName || 'none';
}

/**
 * Presence — Radix's Presence state machine: keeps an element mounted while its exit animation runs.
 *
 * Render the element while `isPresent` is true (`{#if presence.isPresent}`, or `hidden={!presence.isPresent}`
 * for content that stays in the DOM) and attach it with `{@attach presence.attach}`. When `present` turns
 * false, the element keeps rendering (with its closed data-state) if that state starts a new CSS animation,
 * and `isPresent` drops when that animation ends or is cancelled. Without an animation it drops at once.
 */
export class Presence {
    #present: () => boolean;
    #options: PresenceOptions;
    #state = $state<PresenceState>('unmounted');
    #node = $state.raw<HTMLElement | null>(null);
    #prevPresent: boolean;
    #prevAnimationName = 'none';

    constructor(present: () => boolean, options: PresenceOptions = {}) {
        this.#present = present;
        this.#options = options;
        this.#prevPresent = untrack(present);
        this.#state = this.#prevPresent ? 'mounted' : 'unmounted';

        /**
         * define effect
         *
         * The exit animation can only be detected after the DOM shows the closed state (Radix does it in a
         * layout effect), so this effect is the one place that moves the state machine on `present` changes.
         */
        $effect(() => {
            const present = this.#present();
            const node = this.#node;
            void this.isPresent;
            untrack(() => this.#sync(present, node));
        });
    }

    /**
     * true while the element must be rendered: present, or still playing its exit animation
     */
    get isPresent(): boolean {
        return this.#present() || this.#state !== 'unmounted';
    }

    /**
     * Attachment for the presence element: tracks it and listens to its animation events.
     */
    readonly attach: Attachment<HTMLElement> = (node) => {
        const handleStart = (event: AnimationEvent) => {
            if (event.target === node) this.#prevAnimationName = getAnimationName(node);
        };
        const handleEnd = (event: AnimationEvent) => {
            const isCurrentAnimation = getAnimationName(node).includes(CSS.escape(event.animationName));
            if (event.target === node && isCurrentAnimation && this.#state === 'unmountSuspended')
                this.#state = 'unmounted';
        };
        node.addEventListener('animationstart', handleStart);
        node.addEventListener('animationcancel', handleEnd);
        node.addEventListener('animationend', handleEnd);
        this.#node = node;
        return () => {
            node.removeEventListener('animationstart', handleStart);
            node.removeEventListener('animationcancel', handleEnd);
            node.removeEventListener('animationend', handleEnd);
            if (this.#node === node) this.#node = null;
        };
    };

    /**
     * move the state machine after a DOM update (MOUNT / UNMOUNT / ANIMATION_OUT in Radix)
     */
    #sync(present: boolean, node: HTMLElement | null) {
        if (node) this.#options.onUpdate?.(node);
        const wasPresent = this.#prevPresent;
        this.#prevPresent = present;
        if (present !== wasPresent) {
            const current = node ? getAnimationName(node) : 'none';
            if (present) this.#state = 'mounted';
            else if (!node || current === 'none' || getComputedStyle(node).display === 'none')
                this.#state = 'unmounted';
            else this.#state = wasPresent && this.#prevAnimationName !== current ? 'unmountSuspended' : 'unmounted';
        }
        if (this.#state === 'mounted') this.#prevAnimationName = node ? getAnimationName(node) : 'none';
        else if (this.#state === 'unmounted') this.#prevAnimationName = 'none';
    }
}

/**
 * Create a Presence for `present` (a getter, so it stays reactive). Call it during component init.
 *
 * @example
 * const presence = usePresence(() => open);
 * {#if presence.isPresent}<div data-state={open ? 'open' : 'closed'} {@attach presence.attach}>…</div>{/if}
 */
export function usePresence(present: () => boolean, options?: PresenceOptions): Presence {
    return new Presence(present, options);
}
