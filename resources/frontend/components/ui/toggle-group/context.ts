/**
 * define import
 */
import type { ToggleSize, ToggleVariant } from '@/frontend/components/ui/toggle';
import type { RovingFocusGroup } from '@/frontend/components/core/composables/useRovingFocus.svelte';

import { createContext } from 'svelte';

/**
 * define types
 *
 * `variant`, `size` and `spacing` are shadcn's ToggleGroupContext: the group's values win over the item's.
 */
export interface ToggleGroupContext {
    readonly type: 'single' | 'multiple';
    readonly disabled: boolean;
    readonly rovingFocus: boolean;
    readonly variant: ToggleVariant | undefined;
    readonly size: ToggleSize | undefined;
    readonly spacing: number;
    readonly group: RovingFocusGroup;
    isPressed: (value: string) => boolean;
    activate: (value: string) => void;
    deactivate: (value: string) => void;
}

/**
 * define export
 */
export const [getToggleGroupContext, setToggleGroupContext] = createContext<ToggleGroupContext>();
