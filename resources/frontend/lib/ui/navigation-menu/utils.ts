/**
 * define variable
 */
export const ROOT_CONTENT_DISMISS = 'navigationMenu.rootContentDismiss';
export const LINK_SELECT = 'navigationMenu.linkSelect';

/**
 * Radix VisuallyHidden's inline style (the trigger's focus proxy)
 */
export const VISUALLY_HIDDEN_STYLE =
    'position: absolute; border: 0px; width: 1px; height: 1px; padding: 0px; margin: -1px; overflow: hidden; clip: rect(0px, 0px, 0px, 0px); white-space: nowrap; overflow-wrap: normal;';

/**
 * shadcn's navigationMenuTriggerStyle(): the trigger look, for a link that sits next to the triggers
 */
export function navigationMenuTriggerStyle(): string {
    return 'ui-navigation-menu-trigger-style group';
}

/**
 * Radix NavigationMenu's focusFirst: true once focus landed on a candidate (or already was on one)
 */
export function focusFirst(candidates: HTMLElement[]): boolean {
    const previous = document.activeElement;
    return candidates.some((candidate) => {
        if (candidate === previous) return true;
        candidate.focus();
        return document.activeElement !== previous;
    });
}

/**
 * set tabindex -1 on the candidates; returns the undo
 */
export function removeFromTabOrder(candidates: HTMLElement[]): () => void {
    candidates.forEach((candidate) => {
        candidate.dataset.tabindex = candidate.getAttribute('tabindex') || '';
        candidate.setAttribute('tabindex', '-1');
    });
    return () => {
        candidates.forEach((candidate) => {
            candidate.setAttribute('tabindex', candidate.dataset.tabindex ?? '');
        });
    };
}

/**
 * wrap a pointer handler so it only runs for a mouse (touch and pen don't hover)
 */
export function whenMouse<E extends PointerEvent>(handler: (event: E) => void): (event: E) => void {
    return (event) => {
        if (event.pointerType === 'mouse') handler(event);
    };
}

/**
 * call `onResize` on the next frame after any of the elements resizes (and once after observing starts)
 */
export function observeResize(elements: (Element | null)[], onResize: () => void): () => void {
    let frame = 0;
    const observer = new ResizeObserver(() => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(onResize);
    });
    for (const element of elements) if (element) observer.observe(element);
    return () => {
        cancelAnimationFrame(frame);
        observer.disconnect();
    };
}
