/**
 * Motion — the "Animations" preference (Settings > Preferences) and the page transition.
 *
 * The preference lives in this browser (localStorage `motion`, absent = follow the system's reduced-motion setting)
 * and is applied by the inline script in app.blade.php before first paint as `<html data-motion="reduced">`;
 * motion.css then stills the cosmetic animations and transitions, keeping the loading indicators.
 *
 * The page transition is the browser's View Transition, which Inertia starts around the page swap: the old page
 * fades out while the new one fades in over it, so no blank frame shows and what did not change (sidebar, top bar,
 * the settings nav) stays still. The browser animates two snapshots of the viewport, so a large page costs no more
 * than a small one. Browsers without View Transitions simply swap the page.
 */
import type { VisitOptions } from '@inertiajs/core';

/**
 * define types
 */
export type MotionPreference = 'full' | 'reduced';

/**
 * the preference applied to this page
 */
export function motionPreference(): MotionPreference {
    return document.documentElement.dataset.motion === 'reduced' ? 'reduced' : 'full';
}

/**
 * apply a preference to <html> and remember it in this browser
 */
export function setMotionPreference(next: MotionPreference): void {
    if (next === 'reduced') document.documentElement.dataset.motion = 'reduced';
    else delete document.documentElement.dataset.motion;
    localStorage.setItem('motion', next);
}

/**
 * Inertia's `visitOptions` default: a transition for a visit to another page. Reloads, partial reloads, kept
 * state (a table's filters, sorting, paging) and form submissions swap at once. <Link> always passes
 * `viewTransition: false`, so only a visit's own transition (true or a callback) is left as it is.
 */
export function pageTransition(href: string, options: Partial<VisitOptions>): Partial<VisitOptions> {
    if (options.viewTransition || typeof document === 'undefined') return {};
    if (
        (options.method ?? 'get') !== 'get' ||
        options.preserveState === true ||
        options.only?.length ||
        options.except?.length
    )
        return {};
    if (motionPreference() === 'reduced') return {};

    const next = new URL(href, location.href);
    if (next.origin !== location.origin || next.pathname === location.pathname) return {};

    return { viewTransition: true };
}
