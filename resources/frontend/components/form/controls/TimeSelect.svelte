<!--
@component
TimeSelect — an hour and a minute select side by side, for the time row inside the date pickers' panels. The value is
an `HH:mm` string; `minuteStep` sets the minutes offered (a minute off the step stays listed so the value shows).

```svelte
<TimeSelect label={t('form.date.start')} value={startTime} minuteStep={15} onValueChange={(time) => (startTime = time)} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { pad } from '@/frontend/lib/form/controls/dates';

    import { NativeSelect, NativeSelectOption } from './native-select';

    /**
     * define types
     */
    interface Props {
        /** `HH:mm` */
        value: string;
        /** the text in front of the selects */
        label?: string;
        /** minutes between two offered minutes */
        minuteStep?: number;
        disabled?: boolean;
        onValueChange?: (value: string) => void;
    }

    /**
     * define props
     */
    let { value, label, minuteStep = 1, disabled = false, onValueChange }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const HOURS = Array.from({ length: 24 }, (_, hour) => pad(hour));
    const hour = $derived(value.slice(0, 2) || '00');
    const minute = $derived(value.slice(3, 5) || '00');
    const minutes = $derived.by(() => {
        const step = Math.min(Math.max(Math.trunc(minuteStep) || 1, 1), 60);
        const list: string[] = [];
        for (let next = 0; next < 60; next += step) list.push(pad(next));
        if (!list.includes(minute)) list.push(minute);
        return list.sort();
    });
</script>

<div class="time-select" role="group" aria-label={label}>
    {#if label}
        <span class="time-select-label">{label}</span>
    {/if}
    <NativeSelect size="sm" class="time-select-part" value={hour} aria-label={t('form.hours')} {disabled} onchange={(event) => onValueChange?.(`${event.currentTarget.value}:${minute}`)}>
        {#each HOURS as entry (entry)}
            <NativeSelectOption value={entry}>{entry}</NativeSelectOption>
        {/each}
    </NativeSelect>
    <span class="time-select-colon">:</span>
    <NativeSelect size="sm" class="time-select-part" value={minute} aria-label={t('form.minutes')} {disabled} onchange={(event) => onValueChange?.(`${hour}:${event.currentTarget.value}`)}>
        {#each minutes as entry (entry)}
            <NativeSelectOption value={entry}>{entry}</NativeSelectOption>
        {/each}
    </NativeSelect>
</div>
