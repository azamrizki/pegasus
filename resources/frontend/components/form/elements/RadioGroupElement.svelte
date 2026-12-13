<!--
@component
RadioGroupElement — one choice out of a short list, all options in sight. The value is the chosen option's `value`,
`''` while nothing is chosen. `layout` lays the options out in a column (default), a wrapping row, or as bordered cards
that show the label with its description; `itemColumns` (1-4) splits the column and card layouts into a grid on md+.

```svelte
<RadioGroupElement name="plan" label={t('billing.fields.plan')} options={plans} layout="cards" itemColumns={3} required />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption, ElementProps } from '@/frontend/types/components/form';

    import { toIdFragment } from '@/frontend/lib/form/core/path';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { RadioGroup, RadioGroupItem } from '@/frontend/components/form/controls/radio-group';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        options: ChoiceOption[];
        layout?: 'column' | 'row' | 'cards';
        /** grid columns of the column and card layouts on md+ */
        itemColumns?: 1 | 2 | 3 | 4;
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
        options,
        layout = 'column',
        itemColumns = 1,
    }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | number | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const current = $derived(field.value === null || field.value === undefined ? '' : String(field.value));

    /**
     * take the chosen value and validate it now: a radio group has no blur to wait for
     */
    function change(next: string) {
        field.value = next;
        field.blur();
    }
</script>

<FormField {label} {description} {info} error={field.error} {columns} {horizontal} {required} {showIf} class={className}>
    <RadioGroup
        id={field.id}
        value={current}
        onValueChange={change}
        name={field.name}
        disabled={field.disabled}
        orientation={layout === 'row' ? 'horizontal' : layout === 'column' && itemColumns === 1 ? 'vertical' : undefined}
        aria-label={label}
        aria-invalid={field.error ? true : undefined}
        class="form-choices"
        data-layout={layout}
        data-columns={layout === 'row' ? undefined : itemColumns}
    >
        {#each options as option (option.value)}
            {@const optionId = `${field.id}-${toIdFragment(option.value)}`}
            <label for={optionId} class="form-choice" data-disabled={field.disabled || option.disabled ? '' : undefined}>
                <RadioGroupItem id={optionId} value={option.value} disabled={option.disabled} aria-invalid={field.error ? true : undefined} />
                <span class="form-choice-text">
                    <span class="form-choice-label">{option.label}</span>
                    {#if option.description}<span class="form-choice-description">{option.description}</span>{/if}
                </span>
            </label>
        {/each}
    </RadioGroup>
</FormField>
