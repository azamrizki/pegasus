/**
 * define import
 */
import { createContext } from 'svelte';

/**
 * define types
 */
export interface InputOTPSlotState {
    char: string | null;
    placeholderChar: string | null;
    isActive: boolean;
    hasFakeCaret: boolean;
}

export interface InputOTPContext {
    readonly slots: InputOTPSlotState[];
    readonly isFocused: boolean;
    readonly isHovering: boolean;
}

/**
 * define export
 */
export const [getInputOTPContext, setInputOTPContext] = createContext<InputOTPContext>();
