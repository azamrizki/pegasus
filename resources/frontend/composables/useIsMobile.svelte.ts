/**
 * define import
 */
import type { MediaQueryState } from '@/frontend/composables/useMediaQuery.svelte';

import { useMediaQuery } from '@/frontend/composables/useMediaQuery.svelte';

/**
 * define variable
 */
const MOBILE_BREAKPOINT = 768;

/**
 * shadcn's useIsMobile hook: `matches` is true below the 768px breakpoint (reactive; false during SSR).
 * Call it during component init.
 */
export function useIsMobile(): MediaQueryState {
    return useMediaQuery(`(max-width: ${MOBILE_BREAKPOINT - 1}px)`);
}
