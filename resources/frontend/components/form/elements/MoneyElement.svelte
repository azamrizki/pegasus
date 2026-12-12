<!--
@component
MoneyElement — an amount typed with the thousands separators of the active locale (`1.250.000` in `id`, `1,250,000` in
`en`), inserted while typing without moving the caret off the digit it follows. The value is a number, or `null` when
empty (a numeric string from a `decimal` cast is read too). `currency` (ISO code) shows its symbol before the amount
(`Rp`, `$`); `decimals` defaults to 0 for IDR and 2 otherwise, and the decimal separator is the locale's. On blur the
value is clamped to `min` / `max`; a minus is only accepted when `min` is unset or below 0.

```svelte
<MoneyElement name="price" label={t('product.fields.price')} currency="IDR" min={0} required />
<MoneyElement name="fee" currency="USD" decimals={2} max={1000} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { InputGroup, InputGroupAddon, InputGroupInput, InputGroupText } from '@/frontend/components/form/controls/input-group';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** ISO 4217 code (`IDR`, `USD`); its symbol sits before the amount */
        currency?: string;
        /** digits after the decimal separator; 0 for IDR, 2 otherwise */
        decimals?: number;
        min?: number;
        max?: number;
        placeholder?: string;
        readonly?: boolean;
        autofocus?: boolean;
    }

    interface Separators {
        group: string;
        decimal: string;
    }

    /**
     * define props
     */
    let {
        name,
        label,
        description,
        info,
        columns,
        horizontal,
        required,
        disabled = false,
        showIf,
        class: className,
        currency,
        decimals,
        min,
        max,
        placeholder,
        readonly = false,
        autofocus = false,
    }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();

    /**
     * define injection
     */
    const field = useField<number | string | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * `draft` is the text while the field is being typed in (`1.250,` or `-`); it gives way to the formatted value on
     * blur.
     */
    let draft = $state<string | null>(null);
    const digits = $derived(decimals ?? (currency?.toUpperCase() === 'IDR' ? 0 : 2));
    const separators = $derived(separatorsOf(i18n.locale));
    const symbol = $derived(currency ? symbolOf(i18n.locale, currency) : null);
    const grouping = $derived(new Intl.NumberFormat(i18n.locale, { useGrouping: true, maximumFractionDigits: 0 }));
    const display = $derived(new Intl.NumberFormat(i18n.locale, { minimumFractionDigits: digits, maximumFractionDigits: digits }));
    const allowMinus = $derived(min === undefined || min < 0);
    const current = $derived(toNumber(field.value));
    const text = $derived(draft ?? (current === null ? '' : display.format(current)));

    /**
     * the group and decimal separators of a locale
     */
    function separatorsOf(locale: string): Separators {
        const parts = new Intl.NumberFormat(locale).formatToParts(1234567.5);
        return {
            group: parts.find((part) => part.type === 'group')?.value ?? ',',
            decimal: parts.find((part) => part.type === 'decimal')?.value ?? '.',
        };
    }

    /**
     * the narrow symbol of a currency in a locale (`Rp`, `$`), or the code itself when Intl does not know it
     */
    function symbolOf(locale: string, code: string): string {
        try {
            const parts = new Intl.NumberFormat(locale, { style: 'currency', currency: code, currencyDisplay: 'narrowSymbol' }).formatToParts(0);
            return parts.find((part) => part.type === 'currency')?.value ?? code;
        } catch {
            return code;
        }
    }

    /**
     * the stored value as a number: a number, or a numeric string (a `decimal` cast); anything else is empty
     */
    function toNumber(value: unknown): number | null {
        if (typeof value === 'number') return Number.isFinite(value) ? value : null;
        if (typeof value !== 'string' || value.trim() === '') return null;
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : null;
    }

    /**
     * whether a character of the typed text carries meaning (a digit, an accepted decimal separator or minus), as
     * opposed to a group separator the field inserts itself
     */
    function significant(char: string): boolean {
        if (char >= '0' && char <= '9') return true;
        return (char === separators.decimal && digits > 0) || (char === '-' && allowMinus);
    }

    /**
     * the typed text regrouped, and the number it holds (null while it holds none: `''`, `-`)
     */
    function reformat(input: string): { text: string; value: number | null } {
        let negative = false;
        let integer = '';
        let fraction = '';
        let separated = false;
        for (const char of input) {
            if (char >= '0' && char <= '9') {
                if (!separated) integer += char;
                else if (fraction.length < digits) fraction += char;
            } else if (char === '-' && allowMinus && integer === '' && !separated) {
                negative = true;
            } else if (char === separators.decimal && digits > 0 && !separated) {
                separated = true;
            }
        }
        integer = integer.replace(/^0+(?=\d)/, '');
        if (separated && integer === '') integer = '0';
        const sign = negative ? '-' : '';
        const grouped = integer === '' ? '' : grouping.format(BigInt(integer));
        return {
            text: `${sign}${grouped}${separated ? separators.decimal + fraction : ''}`,
            value: integer === '' ? null : Number(`${sign}${integer}.${fraction || '0'}`),
        };
    }

    /**
     * the caret position in `text` after its `count`-th significant character
     */
    function caretAfter(text: string, count: number): number {
        if (count <= 0) return 0;
        let seen = 0;
        for (let index = 0; index < text.length; index++) {
            if (significant(text[index]) && ++seen === count) return index + 1;
        }
        return text.length;
    }

    /**
     * keep the value inside `min` / `max`
     */
    function clamp(value: number): number {
        if (min !== undefined && value < min) return min;
        if (max !== undefined && value > max) return max;
        return value;
    }

    /**
     * take the typed text: regroup it, keep the caret after the same digit, and write the number it holds
     */
    function handleInput(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        const input = event.currentTarget;
        const caret = input.selectionStart ?? input.value.length;
        const before = input.value.slice(0, caret).split('').filter(significant).length;
        const next = reformat(input.value);
        if (next.text !== input.value) {
            input.value = next.text;
            const position = caretAfter(next.text, before);
            input.setSelectionRange(position, position);
        }
        draft = next.text;
        field.value = next.value;
    }

    /**
     * Backspace / Delete next to a group separator removes the digit beyond it, not the separator (which would come
     * straight back)
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLInputElement }) {
        const input = event.currentTarget;
        const start = input.selectionStart;
        if (start === null || start !== input.selectionEnd) return;
        if (event.key === 'Backspace' && start > 0 && input.value[start - 1] === separators.group) {
            input.setSelectionRange(start - 1, start - 1);
        } else if (event.key === 'Delete' && input.value[start] === separators.group) {
            input.setSelectionRange(start + 1, start + 1);
        }
    }

    /**
     * leaving the field: clamp and round the value, show it formatted, then validate
     */
    function handleBlur() {
        draft = null;
        if (current !== null) {
            const value = clamp(Number(current.toFixed(digits)));
            if (value !== current) field.value = value;
        }
        field.blur();
    }

    /**
     * focus the control once mounted
     */
    function focusOnMount(node: HTMLElement) {
        if (autofocus) node.focus();
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <InputGroup class="form-money" data-disabled={field.disabled ? '' : undefined}>
        {#if symbol}
            <InputGroupAddon align="inline-start">
                <InputGroupText>{symbol}</InputGroupText>
            </InputGroupAddon>
        {/if}
        <InputGroupInput
            {@attach focusOnMount}
            id={field.id}
            name={field.name}
            type="text"
            inputmode={digits === 0 ? 'numeric' : 'decimal'}
            autocomplete="off"
            value={text}
            {placeholder}
            {readonly}
            {required}
            disabled={field.disabled}
            aria-invalid={field.error ? true : undefined}
            class="form-money-input"
            oninput={handleInput}
            onkeydown={handleKeydown}
            onblur={handleBlur}
        />
    </InputGroup>
</FormField>
