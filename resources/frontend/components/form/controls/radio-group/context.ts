/**
 * define import
 */
import type { RovingFocusGroup } from '@/frontend/components/core/composables/useRovingFocus.svelte';

import { createContext } from 'svelte';

/**
 * define types
 */
export interface RadioGroupContext {
    readonly value: string | undefined;
    readonly name: string | undefined;
    readonly required: boolean;
    readonly disabled: boolean;
    readonly group: RovingFocusGroup;
    select: (value: string) => void;
}

/**
 * define export
 */
export const [getRadioGroupContext, setRadioGroupContext] = createContext<RadioGroupContext>();
