/**
 * define export
 */
export type { InputOTPContext, InputOTPSlotState } from '@/frontend/lib/form/controls/input-otp/context';

export {
    REGEXP_ONLY_CHARS,
    REGEXP_ONLY_DIGITS,
    REGEXP_ONLY_DIGITS_AND_CHARS,
} from '@/frontend/lib/form/controls/input-otp/regexp';

export { default as InputOTP } from './InputOTP.svelte';
export { default as InputOTPGroup } from './InputOTPGroup.svelte';
export { default as InputOTPSeparator } from './InputOTPSeparator.svelte';
export { default as InputOTPSlot } from './InputOTPSlot.svelte';
