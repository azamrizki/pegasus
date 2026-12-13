<!--
@component
DateRangeElement — a date range typed as `DD/MM/YYYY - DD/MM/YYYY` or picked on the DateRangePicker's panel: quick
ranges (`presets`), two calendars, the chosen range with its day count, and Cancel / Apply (a bottom sheet with one
calendar on a phone). The text can be copied into and pasted from any other date field; one pasted day is a one-day
range. The start goes to `name`, the end to `endName`, both `Y-m-d` (`''` when empty); with `time` both carry a time
(`Y-m-d H:i:s`, the start from 00:00 and the end to 23:59 unless picked). The errors of either show under the field.

```svelte
<DateRangeElement name="period_start" endName="period_end" label={t('report.fields.period')} min="2026-01-01" />
<DateRangeElement name="from" endName="to" label={t('log.fields.period')} time presets={['today', 'yesterday', 'last7']} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { DatePresetKey } from '@/frontend/lib/form/controls/dates';
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { DateRangePicker } from '../controls';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** the dot path of the end day; `name` holds the start day */
        endName: string;
        /** earliest allowed day, `Y-m-d` */
        min?: string;
        /** latest allowed day, `Y-m-d` */
        max?: string;
        /** pick a start and an end time too; both values become `Y-m-d H:i:s` */
        time?: boolean;
        /** minutes between two offered minutes, with `time` */
        minuteStep?: number;
        /** the quick ranges offered: all (`true`, the default), none (`false`) or these, in this order */
        presets?: boolean | DatePresetKey[];
        /** text while the field is empty; defaults to the format */
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, endName, min, max, time = false, minuteStep, presets, placeholder }: Props = $props();

    /**
     * define injection
     */
    const start = useField<string | null>(
        () => name,
        () => disabled,
    );
    const end = useField<string | null>(
        () => endName,
        () => disabled,
    );

    /**
     * define variable
     */
    let problem = $state<string>();
    const error = $derived(problem ?? start.error ?? end.error);

    /**
     * write both ends and validate them
     */
    function change(nextStart: string, nextEnd: string) {
        start.value = nextStart;
        end.value = nextEnd;
        start.blur();
        end.blur();
    }
</script>

<FormField {label} labelFor={start.id} {description} {info} {error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <DateRangePicker
        id={start.id}
        start={start.value ?? ''}
        end={end.value ?? ''}
        bind:problem
        {min}
        {max}
        {time}
        {minuteStep}
        {presets}
        {placeholder}
        title={label}
        clearable={!required}
        disabled={start.disabled}
        invalid={!!(start.error ?? end.error)}
        onValueChange={change}
    />
</FormField>
