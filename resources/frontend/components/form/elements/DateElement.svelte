<!--
@component
DateElement — a date typed as `DD/MM/YYYY` or picked on the DatePicker's calendar panel; the text can be copied into
and pasted from any other date field (other forms such as `2026-12-13` or `13 Des 2026` are read too). The value is a
`Y-m-d` string, `''` when empty; `min` / `max` take the same form. A click on a day saves it (on the chosen day again,
clears it); text that is no date keeps the old value and shows `form.date.invalid` under the field.

```svelte
<DateElement name="birth_date" label={t('operator.fields.birthDate')} max="2010-12-31" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { DatePicker } from '../controls';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** earliest allowed day, `Y-m-d` */
        min?: string;
        /** latest allowed day, `Y-m-d` */
        max?: string;
        /** text while the field is empty; defaults to `DD/MM/YYYY` */
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, min, max, placeholder }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    let problem = $state<string>();
</script>

<FormField {label} labelFor={field.id} {description} {info} error={problem ?? field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <DatePicker
        id={field.id}
        bind:value={() => field.value ?? '', (next) => (field.value = String(next ?? ''))}
        bind:problem
        {min}
        {max}
        {placeholder}
        clearable={!required}
        disabled={field.disabled}
        invalid={!!field.error}
        onValueChange={field.blur}
    />
</FormField>
