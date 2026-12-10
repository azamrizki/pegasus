/**
 * define import
 */
import type { Attachment } from 'svelte/attachments';

/**
 * define types
 */
export interface FocusScopeOptions {
    /** keep focus inside: focus that leaves is pulled back (modal content) */
    trapped?: boolean;
    /** Tab on the last tabbable wraps to the first, Shift+Tab on the first to the last */
    loop?: boolean;
    /** cancelable; the default focuses the first tabbable (or the container) */
    onMountAutoFocus?: (event: Event) => void;
    /** cancelable; the default gives focus back to what had it before the scope mounted */
    onUnmountAutoFocus?: (event: Event) => void;
}

interface Scope {
    paused: boolean;
}

/**
 * define variable
 *
 * Active scopes, top-most last: only the top one traps, the others are paused (Radix's focusScopesStack).
 */
const scopes: Scope[] = [];
let guards = 0;

/**
 * every element Tab can reach inside the container, in DOM order (Radix's getTabbableCandidates)
 */
export function getTabbables(container: HTMLElement): HTMLElement[] {
    const nodes: HTMLElement[] = [];
    const walker = document.createTreeWalker(container, NodeFilter.SHOW_ELEMENT, {
        acceptNode: (node) => {
            const element = node as HTMLElement & { disabled?: boolean; type?: string };
            const isHiddenInput = element.tagName === 'INPUT' && element.type === 'hidden';
            if (element.disabled || element.hidden || isHiddenInput) return NodeFilter.FILTER_SKIP;
            return element.tabIndex >= 0 ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
        },
    });
    while (walker.nextNode()) nodes.push(walker.currentNode as HTMLElement);
    return nodes.filter((node) => !isHidden(node, container));
}

/**
 * hidden by visibility or by a display:none ancestor up to the container
 */
function isHidden(node: HTMLElement, upTo: HTMLElement): boolean {
    if (getComputedStyle(node).visibility === 'hidden') return true;
    for (let current: HTMLElement | null = node; current && current !== upTo; current = current.parentElement) {
        if (getComputedStyle(current).display === 'none') return true;
    }
    return false;
}

/**
 * focus an element without scrolling; inputs get their text selected, like Radix
 */
export function focus(element: HTMLElement | null | undefined, { select = false } = {}) {
    if (!element?.focus) return;
    const previous = document.activeElement;
    element.focus({ preventScroll: true });
    if (select && element !== previous && element instanceof HTMLInputElement) element.select();
}

/**
 * focus the first candidate that accepts focus; true when one did
 */
function focusFirst(candidates: HTMLElement[], { select = false } = {}): boolean {
    const previous = document.activeElement;
    for (const candidate of candidates) {
        focus(candidate, { select });
        if (document.activeElement !== previous) return true;
    }
    return false;
}

/**
 * Radix's FocusGuards: focusable spans at both ends of <body>, so focus has somewhere to land when it
 * leaves a portalled scope and the trap can catch it. Returns the cleanup.
 */
export function useFocusGuards(): () => void {
    const create = () => {
        const span = document.createElement('span');
        span.setAttribute('data-radix-focus-guard', '');
        span.tabIndex = 0;
        span.style.cssText = 'outline: none; opacity: 0; position: fixed; pointer-events: none';
        return span;
    };
    const edges = document.querySelectorAll('[data-radix-focus-guard]');
    document.body.insertAdjacentElement('afterbegin', edges[0] ?? create());
    document.body.insertAdjacentElement('beforeend', edges[1] ?? create());
    guards++;
    return () => {
        if (--guards === 0) document.querySelectorAll('[data-radix-focus-guard]').forEach((node) => node.remove());
    };
}

/**
 * FocusScope — Radix's focus management for overlay content.
 *
 * Attach it to the content (which should have tabindex="-1"):
 * `{@attach focusScope(() => ({ trapped: true, loop: true }))}`. On mount it focuses the first tabbable;
 * on unmount it returns focus to the element that had it. Both steps can be cancelled by the callbacks.
 */
export function focusScope(options: () => FocusScopeOptions): Attachment<HTMLElement> {
    return (container) => {
        const scope: Scope = { paused: false };
        const below = scopes.at(-1);
        if (below) below.paused = true;
        scopes.push(scope);
        let lastFocused: HTMLElement | null = null;
        const previouslyFocused = document.activeElement as HTMLElement | null;

        const handleFocusIn = (event: FocusEvent) => {
            if (scope.paused || !options().trapped) return;
            const target = event.target as HTMLElement | null;
            if (target && container.contains(target)) lastFocused = target;
            else focus(lastFocused, { select: true });
        };
        const handleFocusOut = (event: FocusEvent) => {
            if (scope.paused || !options().trapped) return;
            const related = event.relatedTarget as HTMLElement | null;
            if (related === null) return;
            if (!container.contains(related)) focus(lastFocused, { select: true });
        };
        const handleKeydown = (event: KeyboardEvent) => {
            const { loop, trapped } = options();
            if ((!loop && !trapped) || scope.paused) return;
            if (event.key !== 'Tab' || event.altKey || event.ctrlKey || event.metaKey) return;
            const focused = document.activeElement;
            const tabbables = getTabbables(container);
            const first = tabbables[0];
            const last = tabbables.at(-1);
            if (!first || !last) {
                if (focused === container) event.preventDefault();
            } else if (!event.shiftKey && focused === last) {
                event.preventDefault();
                if (loop) focus(first, { select: true });
            } else if (event.shiftKey && focused === first) {
                event.preventDefault();
                if (loop) focus(last, { select: true });
            }
        };
        /** when the focused element is removed, focus would fall to <body>: keep it in the scope */
        const observer = new MutationObserver((mutations) => {
            if (document.activeElement !== document.body || !options().trapped) return;
            if (mutations.some((mutation) => mutation.removedNodes.length > 0)) focus(container);
        });

        document.addEventListener('focusin', handleFocusIn);
        document.addEventListener('focusout', handleFocusOut);
        container.addEventListener('keydown', handleKeydown);
        observer.observe(container, { childList: true, subtree: true });

        if (!container.contains(document.activeElement)) {
            const event = new CustomEvent('focusScope.autoFocusOnMount', { bubbles: false, cancelable: true });
            options().onMountAutoFocus?.(event);
            if (!event.defaultPrevented) {
                const candidates = getTabbables(container).filter((node) => node.tagName !== 'A');
                if (!focusFirst(candidates, { select: true })) focus(container);
            }
        }

        return () => {
            document.removeEventListener('focusin', handleFocusIn);
            document.removeEventListener('focusout', handleFocusOut);
            container.removeEventListener('keydown', handleKeydown);
            observer.disconnect();
            /** Radix defers this a tick so the unmount finishes before focus moves */
            setTimeout(() => {
                const event = new CustomEvent('focusScope.autoFocusOnUnmount', { bubbles: false, cancelable: true });
                options().onUnmountAutoFocus?.(event);
                if (!event.defaultPrevented) focus(previouslyFocused ?? document.body, { select: true });
                scopes.splice(scopes.indexOf(scope), 1);
                if (scopes.at(-1)) scopes.at(-1)!.paused = false;
            });
        };
    };
}
