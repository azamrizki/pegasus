<!--
@component
DateTimeElement — a date and a time of day side by side (DatePicker + TimePicker). The value is a `Y-m-d H:i:s` string
with the seconds always `00`, `''` while no date is chosen; a time picked before the date waits for it, a date without
a time takes `00:00`.

```svelte
<DateTimeElement name="published_at" label={t('post.fields.publishedAt')} minuteStep={15} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '../types';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '../core/useField.svelte';

    import DatePicker from '../controls/DatePicker.svelte';
    import FormField from '../FormField.svelte';
    import TimePicker from '../controls/TimePicker.svelte';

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
        /** text of the date while none is chosen; defaults to `form.pickDate` */
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, min, max, minuteStep = 5, placeholder }: Props = $props();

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

    /**
     * define variable
     *
     * `pendingTime` holds a time picked while there is no date yet; the value cannot carry it on its own.
     */
    let pendingTime = $state('');
    const parts = $derived(/^(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}:\d{2}))?/.exec(field.value ?? ''));
    const date = $derived(parts?.[1] ?? '');
    const time = $derived(date ? (parts?.[2] ?? '00:00') : pendingTime);

    /**
     * write the date with the current time (or none when the date was cleared)
     */
    function changeDate(next: string) {
        field.value = next ? `${next} ${time || '00:00'}:00` : '';
        field.blur();
    }

    /**
     * write the time onto the chosen date, or keep it until a date is picked
     */
    function changeTime(next: string) {
        if (!date) {
            pendingTime = next;
            return;
        }
        field.value = `${date} ${next || '00:00'}:00`;
        field.blur();
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <div class="form-date-time">
        <DatePicker id={field.id} value={date} {min} {max} placeholder={placeholder ?? t('form.pickDate')} disabled={field.disabled} invalid={!!field.error} onValueChange={changeDate} />
        <TimePicker id="{field.id}-time" value={time} {minuteStep} disabled={field.disabled} invalid={!!field.error} class="form-date-time-time" onValueChange={changeTime} />
    </div>
</FormField>
