/**
 * define variable
 *
 * One lock count for the document: nested modals share the lock, the last unlock releases it.
 */
let locks = 0;
let style: HTMLStyleElement | null = null;

/**
 * Lock page scrolling while a modal is open, like Radix (react-remove-scroll): the body stops scrolling and
 * a right margin the width of the scrollbar keeps the layout from shifting. Returns the unlock function.
 */
export function lockScroll(): () => void {
    if (locks++ === 0) {
        const gap = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
        style = document.createElement('style');
        style.textContent = `body[data-scroll-locked] { overflow: hidden !important; overscroll-behavior: contain; position: relative !important; margin-right: ${gap}px !important; }`;
        document.head.appendChild(style);
        document.body.setAttribute('data-scroll-locked', '1');
    }
    let released = false;
    return () => {
        if (released) return;
        released = true;
        if (--locks === 0) {
            document.body.removeAttribute('data-scroll-locked');
            style?.remove();
            style = null;
        }
    };
}

/**
 * define variable
 */
const hiddenCounts = new WeakMap<Element, number>();

/**
 * Hide everything except `keep` from assistive technology (the aria-hidden package Radix uses for modals):
 * every sibling along the path from <body> to each kept element gets aria-hidden. Returns the undo function.
 */
export function hideOthers(keep: Element[]): () => void {
    const marked: Element[] = [];
    const keepPath = new Set<Element>();
    keep.forEach((element) => {
        for (let node: Element | null = element; node && node !== document.body; node = node.parentElement)
            keepPath.add(node);
    });
    const walk = (parent: Element) => {
        for (const child of Array.from(parent.children)) {
            if (keep.includes(child) || ['SCRIPT', 'STYLE', 'TEMPLATE'].includes(child.tagName)) continue;
            if (keepPath.has(child)) walk(child);
            else if (child.getAttribute('aria-live') === null) {
                const count = hiddenCounts.get(child) ?? 0;
                if (count === 0 && child.getAttribute('aria-hidden') === 'true') continue;
                hiddenCounts.set(child, count + 1);
                child.setAttribute('aria-hidden', 'true');
                marked.push(child);
            }
        }
    };
    walk(document.body);
    return () => {
        marked.forEach((element) => {
            const count = (hiddenCounts.get(element) ?? 1) - 1;
            hiddenCounts.set(element, count);
            if (count === 0) element.removeAttribute('aria-hidden');
        });
    };
}
