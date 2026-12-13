<!--
@component
DateTimeElement — a date and a time of day in one field, typed as `DD/MM/YYYY HH:mm` or picked on the DatePicker's
panel (a calendar with an hour and a minute select, saved on Apply; Now takes the current time). The text can be
copied into and pasted from any other date field; a pasted date without a time keeps the current time (or 00:00). The
value is a `Y-m-d H:i:s` string with the seconds always `00`, `''` when empty; `min` / `max` are `Y-m-d`.

```svelte
<DateTimeElement name="published_at" label={t('post.fields.publishedAt')} minuteStep={15} />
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
        /** minutes between two offered minutes */
        minuteStep?: number;
        /** text while the field is empty; defaults to `DD/MM/YYYY HH:mm` */
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, min, max, minuteStep = 5, placeholder }: Props = $props();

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
        time
        {min}
        {max}
        {minuteStep}
        {placeholder}
        clearable={!required}
        disabled={field.disabled}
        invalid={!!field.error}
        onValueChange={field.blur}
    />
</FormField>
