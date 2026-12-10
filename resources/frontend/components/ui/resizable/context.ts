/**
 * define import
 */
import type { ResizableGroup } from '@/frontend/components/core/composables/useResizable.svelte';

import { createContext } from 'svelte';

/**
 * define export
 */
export const [getResizableGroupContext, setResizableGroupContext] = createContext<ResizableGroup>();
