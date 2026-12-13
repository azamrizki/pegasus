<!--
@component
SliderElement — a number picked on a track. The value is a number, or `[from, to]` with `range` (two thumbs); an empty
value starts at `min` (`[min, max]` for a range). `showValue` prints the current value(s) next to the label, through
`format` when given. Validates when a drag or key press ends.

```svelte
<SliderElement name="volume" label={t('settings.fields.volume')} min={0} max={100} step={5} showValue />
<SliderElement name="price" range min={0} max={1000} showValue format={(value) => `Rp ${value}`} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Slider } from '@/frontend/components/form/controls/slider';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** two thumbs; the value is `[from, to]` */
        range?: boolean;
        min?: number;
        max?: number;
        step?: number;
        /** print the current value(s) next to the label */
        showValue?: boolean;
        /** how a value is printed with `showValue` */
        format?: (value: number) => string;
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
        range = false,
        min = 0,
        max = 100,
        step = 1,
        showValue = false,
        format = String,
    }: Props = $props();

    /**
     * define injection
     */
    const field = useField<number | number[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const values = $derived.by(() => {
        const value = field.value;
        if (range) return Array.isArray(value) && value.length === 2 ? value : [min, max];
        return [typeof value === 'number' ? value : min];
    });
    const printed = $derived(values.map((value) => format(value)).join(' – '));

    /**
     * write the dragged value(s): a number, or `[from, to]` with `range`
     */
    function change(next: number[]) {
        field.value = range ? [next[0], next[1]] : next[0];
    }
</script>

<FormField {label} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className ? `form-slider ${className}` : 'form-slider'}>
    {#if showValue}
        <output class="form-slider-value" for={field.id} data-labelled={label ? '' : undefined}>{printed}</output>
    {/if}
    <Slider
        id={field.id}
        value={values}
        onValueChange={change}
        onValueCommit={field.blur}
        {min}
        {max}
        {step}
        name={field.name}
        disabled={field.disabled}
        aria-label={label}
        aria-invalid={field.error ? true : undefined}
    />
</FormField>
