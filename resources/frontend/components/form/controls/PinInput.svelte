<!--
@component
PinInput — the 6-digit PIN field: InputOTP with digits only and masked boxes. Inside an Inertia `<Form>` the
`name` carries the value; outside one, bind `value`.

```svelte
<PinInput id="lock-pin" name="pin" invalid={!!errors.pin} disabled={processing} onComplete={() => submit()} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ClassValue } from 'svelte/elements';

    import { InputOTP, InputOTPGroup, REGEXP_ONLY_DIGITS } from '@/frontend/components/form/controls/input-otp';
    import PinInputSlot from './PinInputSlot.svelte';

    /**
     * define types
     */
    interface Props {
        value?: string;
        id?: string;
        name?: string;
        invalid?: boolean;
        disabled?: boolean;
        onComplete?: (value: string) => void;
        /** classes of the boxes' container, e.g. `login-otp` to center them */
        class?: ClassValue;
    }

    /**
     * define props
     */
    let { value = $bindable(''), id, name, invalid = false, disabled = false, onComplete, class: className }: Props = $props();

    /**
     * define variable
     */
    const length = 6;
    const indexes = Array.from({ length }, (_, index) => index);

    /**
     * a PIN is no saved password: password managers (1Password, LastPass, Bitwarden, Dashlane) leave the field alone
     */
    const ignoredByPasswordManagers = { 'data-1p-ignore': '', 'data-lpignore': 'true', 'data-bwignore': '', 'data-form-type': 'other' };
</script>

<InputOTP bind:value {id} {name} maxLength={length} pattern={REGEXP_ONLY_DIGITS} autocomplete="off" {...ignoredByPasswordManagers} containerClass={['pin-input', className]} aria-invalid={invalid || undefined} {disabled} {onComplete}>
    <InputOTPGroup>
        {#each indexes as index (index)}
            <PinInputSlot {index} />
        {/each}
    </InputOTPGroup>
</InputOTP>
