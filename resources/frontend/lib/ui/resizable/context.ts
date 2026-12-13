/**
 * define import
 */
import type { ResizableGroup } from '@/frontend/lib/core/composables/useResizable.svelte';

import { createContext } from 'svelte';

/**
 * define export
 */
export const [getResizableGroupContext, setResizableGroupContext] = createContext<ResizableGroup>();
