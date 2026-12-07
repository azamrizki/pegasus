/**
 * define import
 */
import { createContext } from 'svelte';

/**
 * define types
 */
export type Direction = 'ltr' | 'rtl';

export interface DirectionContext {
    readonly current: Direction;
}

/**
 * define context
 *
 * Holds a getter-backed object so a change of the provider's prop reaches every reader.
 */
const [getDirectionContext, setDirectionContext, hasDirectionContext] = createContext<DirectionContext>();

export { setDirectionContext };

/**
 * read the reading direction set by the closest DirectionProvider, 'ltr' without one (Radix useDirection)
 */
export function useDirection(): DirectionContext {
    return hasDirectionContext() ? getDirectionContext() : { current: 'ltr' };
}
