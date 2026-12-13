<!--
@component
DateElement — a date field on the DatePicker (Popover + Calendar). The value is a `Y-m-d` string, `''` when empty;
`min` / `max` take the same form. Picking the chosen day again clears it.

```svelte
<DateElement name="birth_date" label={t('operator.fields.birthDate')} max="2010-12-31" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';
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
        /** text while no date is chosen; defaults to `form.pickDate` */
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, min, max, placeholder }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <DatePicker
        id={field.id}
        bind:value={() => field.value ?? '', (next) => (field.value = String(next ?? ''))}
        {min}
        {max}
        placeholder={placeholder ?? t('form.pickDate')}
        disabled={field.disabled}
        invalid={!!field.error}
        onValueChange={field.blur}
    />
</FormField>
