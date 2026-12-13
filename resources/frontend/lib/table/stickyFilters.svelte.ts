/**
 * define import
 */
import { tick } from 'svelte';

/**
 * define types
 */
export interface StickyFiltersOptions {
    /** whether the table has a filter panel */
    enabled: () => boolean;
    /** whether the panel shows in place, under the toolbar */
    open: () => boolean;
    setOpen: (open: boolean) => void;
    /** an element below the panel that stays in the flow (the rows); its screen position is kept when the panel folds or opens */
    anchor: () => HTMLElement | null;
}

/**
 * define variable
 */
const MARGIN = 48;

/**
 * StickyFilters — how DataTable's filter panel behaves while its toolbar sticks below the app header. The panel starts
 * open, in place under the toolbar. Once the page has scrolled so far that the panel sits wholly under the stuck
 * toolbar, it folds, and the page scrolls back by its height so nothing on screen moves. While stuck, the Filter button
 * opens the panel floating over the rows (`floating`). Scrolling back up near the top opens the panel in place again,
 * slid in under the toolbar the same way, so it shows as the page reaches the top (a jump straight to the top just
 * opens it). A panel the operator closed by hand stays closed.
 *
 * DataTable binds `sentinel` (an empty element right before the sticky toolbar), `sticky` (the sticky toolbar) and
 * `panel` (the wrapper of the in-place panel), and calls `update()` on scroll and resize.
 */
export class StickyFilters {
    stuck = $state(false);
    floating = $state(false);
    sentinel: HTMLElement | null = null;
    sticky: HTMLElement | null = null;
    panel: HTMLElement | null = null;

    readonly #options: StickyFiltersOptions;
    #folded = false;

    constructor(options: StickyFiltersOptions) {
        this.#options = options;
    }

    /**
     * how far the page has scrolled past the point where the toolbar sticks (0 or less: not stuck)
     */
    #depth(): number {
        if (!this.sentinel || !this.sticky) return 0;
        const top = Number.parseFloat(getComputedStyle(this.sticky).top) || 0;
        return top - this.sentinel.getBoundingClientRect().top;
    }

    /**
     * follow the scroll position: note whether the toolbar is stuck, fold or reopen the panel
     */
    update = () => {
        const depth = this.#depth();
        this.stuck = depth > 0.5;
        if (!this.#options.enabled()) return;

        if (!this.stuck && this.floating) {
            this.floating = false;
            this.#folded = false;
            this.#options.setOpen(true);
            return;
        }

        if (this.#options.open()) {
            const height = this.panel?.offsetHeight ?? 0;
            if (height && depth > height + MARGIN) {
                this.#folded = true;
                this.#keepAnchor(() => this.#options.setOpen(false));
            }
        } else if (this.#folded && depth < MARGIN / 2) {
            this.#folded = false;
            if (depth > -MARGIN * 2) this.#keepAnchor(() => this.#options.setOpen(true));
            else this.#options.setOpen(true);
        }
    };

    /**
     * change the panel, then scroll so the anchor (the rows) is where it was on screen; measuring the anchor instead of
     * the panel also covers the browser pulling the page up itself when the change shortens it at the very bottom
     */
    #keepAnchor(change: () => void) {
        const anchor = this.#options.anchor();
        const before = anchor?.getBoundingClientRect().top;
        change();
        void tick().then(() => {
            if (!anchor?.isConnected || before === undefined) return;
            const shift = anchor.getBoundingClientRect().top - before;
            if (shift) window.scrollBy({ top: shift, behavior: 'instant' });
        });
    }

    /**
     * the Filter button: while stuck it floats the panel over the rows (or, when the panel is still in place, scrolls
     * up to it); otherwise it opens or closes the panel in place
     */
    toggle = () => {
        if (this.stuck && this.#options.open()) {
            window.scrollBy({ top: -this.#depth(), behavior: 'smooth' });
        } else if (this.stuck) {
            this.floating = !this.floating;
        } else {
            this.#folded = false;
            this.#options.setOpen(!this.#options.open());
        }
    };

    /**
     * close the floating panel
     */
    close = () => {
        this.floating = false;
    };
}
