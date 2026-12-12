<!--
@component
OtpElement — a one-time code in separate boxes (ui InputOTP), characters visible. `length` sets the boxes, `pattern`
the characters allowed (`digits` or `alphanumeric`), `separator` splits the boxes in two halves. The value is the
typed code (a string); a complete code is validated at once and handed to `onComplete`.

```svelte
<OtpElement name="code" label={t('auth.fields.code')} separator onComplete={() => form.submit()} />
<OtpElement name="voucher" length={8} pattern="alphanumeric" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot, REGEXP_ONLY_DIGITS, REGEXP_ONLY_DIGITS_AND_CHARS } from '@/frontend/components/form/controls/input-otp';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** number of boxes */
        length?: number;
        /** the characters allowed */
        pattern?: 'digits' | 'alphanumeric';
        /** split the boxes in two halves */
        separator?: boolean;
        /** called with the code once every box is filled */
        onComplete?: (value: string) => void;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, length = 6, pattern = 'digits', separator = false, onComplete }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * The boxes as groups of slot indexes: one group, or two halves around the separator.
     */
    const groups = $derived.by(() => {
        const indexes = Array.from({ length }, (_, index) => index);
        if (!separator || length < 2) return [indexes];
        const half = Math.ceil(length / 2);
        return [indexes.slice(0, half), indexes.slice(half)];
    });

    /**
     * validate the full code and tell the caller
     */
    function complete(value: string) {
        field.blur();
        onComplete?.(value);
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <InputOTP
        id={field.id}
        bind:value={() => field.value ?? '', (next) => (field.value = next)}
        maxLength={length}
        pattern={pattern === 'digits' ? REGEXP_ONLY_DIGITS : REGEXP_ONLY_DIGITS_AND_CHARS}
        inputmode={pattern === 'digits' ? 'numeric' : 'text'}
        autocomplete="one-time-code"
        containerClass="form-otp"
        aria-invalid={field.error ? true : undefined}
        disabled={field.disabled}
        onComplete={complete}
        onblur={field.blur}
    >
        {#each groups as group (group[0])}
            {#if group[0] !== 0}<InputOTPSeparator />{/if}
            <InputOTPGroup>
                {#each group as index (index)}
                    <InputOTPSlot {index} aria-invalid={field.error ? true : undefined} />
                {/each}
            </InputOTPGroup>
        {/each}
    </InputOTP>
</FormField>
