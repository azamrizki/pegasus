/**
 * define import
 */
import { MediaQuery } from 'svelte/reactivity';

/**
 * define types
 */
export interface MediaQueryState {
    /** whether the query matches now; reactive, follows the media query's change events */
    readonly matches: boolean;
}

/**
 * shadcn's useMediaQuery hook on top of Svelte's MediaQuery: `matches` is read from matchMedia in the
 * browser right away (the React hook starts at false for one render) and is `fallback` during SSR.
 * Call it during component init.
 *
 * @example
 * const desktop = useMediaQuery('(min-width: 768px)');
 * {#if desktop.matches}…{/if}
 */
export function useMediaQuery(query: string, fallback = false): MediaQueryState {
    const media = new MediaQuery(query, fallback);
    return {
        get matches() {
            return media.current;
        },
    };
}
