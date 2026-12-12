<!--
@component
NumberElement — a number field with − / + buttons, typed as text (`inputmode="decimal"`, never the browser's spinner).
The value is a number, or `null` when empty (a numeric string, such as a filter read from the address bar, shows as
its number). ArrowUp / ArrowDown step it; on blur it is clamped to `min` / `max` and
rounded to `decimals`. A comma is read as the decimal separator. `prefix` / `suffix` are text inside the field.

```svelte
<NumberElement name="quantity" label={t('order.fields.quantity')} min={1} max={99} required />
<NumberElement name="price" min={0} step={0.5} decimals={2} prefix="Rp" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput, InputGroupText } from '@/frontend/components/form/controls/input-group';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        min?: number;
        max?: number;
        /** how much the buttons and arrow keys add or take */
        step?: number;
        /** digits after the decimal point; the value is rounded to them on blur. Without it any decimals are kept */
        decimals?: number;
        placeholder?: string;
        /** text inside the field before the value */
        prefix?: string;
        /** text inside the field after the value */
        suffix?: string;
        readonly?: boolean;
        autofocus?: boolean;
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
        min,
        max,
        step = 1,
        decimals,
        placeholder,
        prefix,
        suffix,
        readonly = false,
        autofocus = false,
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<number | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * `draft` is the text while the field is being typed in (`1.`, `-`); it gives way to the formatted value on blur.
     */
    let draft = $state<string | null>(null);
    const current = $derived(toNumber(field.value));
    const text = $derived(draft ?? format(current));
    const locked = $derived(field.disabled || readonly);
    const atMin = $derived(min !== undefined && current !== null && current <= min);
    const atMax = $derived(max !== undefined && current !== null && current >= max);

    /**
     * the value as a number: a number, or a numeric string (a filter read back from the address bar); else null
     */
    function toNumber(value: unknown): number | null {
        if (typeof value === 'number') return Number.isFinite(value) ? value : null;
        if (typeof value !== 'string' || value.trim() === '') return null;
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : null;
    }

    /**
     * the value as the field shows it
     */
    function format(value: number | null): string {
        if (value === null) return '';
        return decimals === undefined ? String(value) : value.toFixed(decimals);
    }

    /**
     * digits after the decimal point of a number
     */
    function decimalsOf(value: number): number {
        const [, fraction = ''] = String(value).split('.');
        return fraction.length;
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
     * round to a number of decimals without the float noise of `0.1 + 0.2`
     */
    function round(value: number, digits: number): number {
        return Number(value.toFixed(digits));
    }

    /**
     * the typed text without what a number cannot hold: digits, one separator (`.` or `,`), a leading minus
     */
    function sanitize(input: string): string {
        const allowMinus = min === undefined || min < 0;
        const allowFraction = decimals === undefined || decimals > 0;
        let result = '';
        let separator = false;
        for (const char of input.trim()) {
            if (char >= '0' && char <= '9') result += char;
            else if (char === '-' && allowMinus && result === '') result += char;
            else if ((char === '.' || char === ',') && allowFraction && !separator) {
                separator = true;
                result += '.';
            }
        }
        return result;
    }

    /**
     * the number in a sanitized text, or null when it holds none yet (`''`, `-`, `.`)
     */
    function parse(input: string): number | null {
        const value = Number.parseFloat(input);
        return Number.isFinite(value) ? value : null;
    }

    /**
     * take the typed text: keep it as the draft and write the number it holds
     */
    function handleInput(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        const clean = sanitize(event.currentTarget.value);
        if (clean !== event.currentTarget.value) event.currentTarget.value = clean;
        draft = clean;
        field.value = parse(clean);
    }

    /**
     * leaving the field: clamp and round the value, show it formatted, then validate
     */
    function handleBlur() {
        draft = null;
        if (current !== null) {
            const value = clamp(decimals === undefined ? current : round(current, decimals));
            if (value !== current) field.value = value;
        }
        field.blur();
    }

    /**
     * add `direction` steps to the value, starting from `min` (or 0) when it is empty
     */
    function stepBy(direction: 1 | -1) {
        if (locked) return;
        const base = current ?? clamp(0);
        const digits = decimals ?? Math.max(decimalsOf(step), decimalsOf(base));
        const next = current === null ? base : clamp(round(base + direction * step, digits));
        draft = null;
        field.value = next;
    }

    /**
     * ArrowUp / ArrowDown step the value
     */
    function handleKeydown(event: KeyboardEvent) {
        if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') return;
        event.preventDefault();
        stepBy(event.key === 'ArrowUp' ? 1 : -1);
    }

    /**
     * a button stepped the value: validate it like a change
     */
    function handleButton(direction: 1 | -1) {
        stepBy(direction);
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
    <InputGroup class="form-number" data-disabled={field.disabled ? '' : undefined}>
        <InputGroupAddon align="inline-start">
            <InputGroupButton
                size="icon-xs"
                tabindex={-1}
                disabled={locked || atMin}
                aria-label={t('form.decrease')}
                title={t('form.decrease')}
                aria-controls={field.id}
                onclick={() => handleButton(-1)}
            >
                <Icon name="minus" />
            </InputGroupButton>
            {#if prefix}<InputGroupText>{prefix}</InputGroupText>{/if}
        </InputGroupAddon>
        <InputGroupInput
            {@attach focusOnMount}
            id={field.id}
            name={field.name}
            type="text"
            inputmode={decimals === 0 ? 'numeric' : 'decimal'}
            autocomplete="off"
            role="spinbutton"
            aria-valuenow={current ?? undefined}
            aria-valuemin={min}
            aria-valuemax={max}
            value={text}
            {placeholder}
            {readonly}
            {required}
            disabled={field.disabled}
            aria-invalid={field.error ? true : undefined}
            class="form-number-input"
            oninput={handleInput}
            onkeydown={handleKeydown}
            onblur={handleBlur}
        />
        <InputGroupAddon align="inline-end">
            {#if suffix}<InputGroupText>{suffix}</InputGroupText>{/if}
            <InputGroupButton
                size="icon-xs"
                tabindex={-1}
                disabled={locked || atMax}
                aria-label={t('form.increase')}
                title={t('form.increase')}
                aria-controls={field.id}
                onclick={() => handleButton(1)}
            >
                <Icon name="plus" />
            </InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
</FormField>
