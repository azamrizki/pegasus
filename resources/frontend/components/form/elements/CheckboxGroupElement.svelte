<!--
@component
CheckboxGroupElement — several choices out of a list: one checkbox per option. The value is the array of the checked
options' values, in the order they were checked. `layout` lays the options out in a column (default), a wrapping row,
or as bordered cards that show the label with its description; `columns` (1-4) splits the column and card layouts
into a grid on md+.

```svelte
<CheckboxGroupElement name="channels" label={t('notification.fields.channels')} options={channels} layout="cards" columns={2} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption, ElementProps } from '../types';

    import { toIdFragment } from '../core/path';
    import { useField } from '../core/useField.svelte';

    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        options: ChoiceOption[];
        layout?: 'column' | 'row' | 'cards';
        /** grid columns of the column and card layouts on md+ */
        columns?: 1 | 2 | 3 | 4;
    }

    /**
     * define props
     */
    let {
        name,
        label,
        description,
        info,
        span,
        horizontal,
        required,
        disabled = false,
        showIf,
        class: className,
        options,
        layout = 'column',
        columns = 1,
    }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const selected = $derived(Array.isArray(field.value) ? field.value : []);

    /**
     * check or uncheck one option and validate the list now: checkboxes have no blur to wait for
     */
    function toggle(value: string, checked: boolean) {
        const others = selected.filter((item) => item !== value);
        field.value = checked ? [...others, value] : others;
        field.blur();
    }
</script>

<FormField {label} {description} {info} error={field.error} {span} {horizontal} {required} {showIf} class={className}>
    <div id={field.id} role="group" aria-label={label} class="form-choices" data-layout={layout} data-columns={layout === 'row' ? undefined : columns}>
        {#each options as option (option.value)}
            {@const optionId = `${field.id}-${toIdFragment(option.value)}`}
            <label for={optionId} class="form-choice" data-disabled={field.disabled || option.disabled ? '' : undefined}>
                <Checkbox
                    id={optionId}
                    value={option.value}
                    checked={selected.includes(option.value)}
                    onCheckedChange={(checked) => toggle(option.value, checked === true)}
                    disabled={field.disabled || option.disabled}
                    aria-invalid={field.error ? true : undefined}
                />
                <span class="form-choice-text">
                    <span class="form-choice-label">{option.label}</span>
                    {#if option.description}<span class="form-choice-description">{option.description}</span>{/if}
                </span>
            </label>
        {/each}
    </div>
</FormField>
