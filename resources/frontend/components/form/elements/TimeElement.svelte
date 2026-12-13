<!--
@component
TimeElement — a time of day on the TimePicker (an hour column and a minute column in a popover). The value is an
`H:i` string, `''` when empty; `minuteStep` sets the minutes offered.

```svelte
<TimeElement name="opens_at" label={t('shop.fields.opensAt')} minuteStep={15} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import FormField from '../FormField.svelte';
    import { TimePicker } from '../controls';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** minutes between two offered minutes */
        minuteStep?: number;
        /** text while no time is chosen; defaults to `form.pickTime` */
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, minuteStep = 5, placeholder }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <TimePicker
        id={field.id}
        bind:value={() => field.value ?? '', (next) => (field.value = next ?? '')}
        {minuteStep}
        {placeholder}
        disabled={field.disabled}
        invalid={!!field.error}
        onValueChange={field.blur}
    />
</FormField>
