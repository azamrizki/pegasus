/**
 * define import
 */
import type { Direction } from '@/frontend/components/ui/direction';
import type { Orientation, RovingFocusGroup } from '@/frontend/components/core/composables/useRovingFocus.svelte';

import { createContext } from 'svelte';

/**
 * define types
 */
export type TabsActivationMode = 'automatic' | 'manual';

export interface TabsContext {
    readonly value: string | undefined;
    readonly orientation: Orientation;
    readonly dir: Direction;
    readonly activationMode: TabsActivationMode;
    triggerId: (value: string) => string;
    contentId: (value: string) => string;
    select: (value: string) => void;
}

/**
 * define export
 */
export const [getTabsContext, setTabsContext] = createContext<TabsContext>();
export const [getTabsListContext, setTabsListContext] = createContext<RovingFocusGroup>();
