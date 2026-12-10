<!--
@component
TimePicker — a time field built on the ui Popover: a column of hours and a column of minutes (never the browser's own
time input). The value is an `H:i` string (`''` when empty); `minuteStep` sets the minutes offered. Picking an hour
keeps the popover open, picking a minute closes it.

```svelte
<TimePicker id="{id}-time" bind:value={time} minuteStep={15} placeholder={t('form.pickTime')} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ClassValue } from 'svelte/elements';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';

    /**
     * define types
     */
    interface TimeParts {
        hour: string;
        minute: string;
    }

    interface Props {
        /** `H:i`; an `H:i:s` value is read too */
        value?: string | null;
        id?: string;
        /** text while no time is chosen; defaults to `form.pickTime` */
        placeholder?: string;
        /** minutes between two offered minutes */
        minuteStep?: number;
        disabled?: boolean;
        invalid?: boolean;
        'aria-label'?: string;
        class?: ClassValue;
        onValueChange?: (value: string) => void;
    }

    /**
     * define props
     */
    let {
        value = $bindable(''),
        id,
        placeholder,
        minuteStep = 5,
        disabled = false,
        invalid = false,
        'aria-label': ariaLabel,
        class: className,
        onValueChange,
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * A minute off the step (`14:07` with a step of 5) is still listed, so the current value always shows as chosen.
     */
    const HOURS = Array.from({ length: 24 }, (_, hour) => pad(hour));
    let open = $state(false);
    const parts = $derived(parseTime(value));
    const minutes = $derived.by(() => {
        const step = Math.min(Math.max(Math.trunc(minuteStep) || 1, 1), 60);
        const list: string[] = [];
        for (let minute = 0; minute < 60; minute += step) list.push(pad(minute));
        if (parts && !list.includes(parts.minute)) list.push(parts.minute);
        return list.sort();
    });

    /**
     * a number as two digits
     */
    function pad(part: number): string {
        return String(part).padStart(2, '0');
    }

    /**
     * an `H:i` (or `H:i:s`) string as its hour and minute, or null
     */
    function parseTime(input: unknown): TimeParts | null {
        const match = typeof input === 'string' ? /^(\d{1,2}):(\d{2})/.exec(input) : null;
        if (!match) return null;
        const hour = Number(match[1]);
        const minute = Number(match[2]);
        return hour < 24 && minute < 60 ? { hour: pad(hour), minute: pad(minute) } : null;
    }

    /**
     * write the value and tell the caller
     */
    function change(next: string) {
        value = next;
        onValueChange?.(next);
    }

    /**
     * take the hour, keeping the minute (or `00`)
     */
    function pickHour(hour: string) {
        change(`${hour}:${parts?.minute ?? '00'}`);
    }

    /**
     * take the minute, keeping the hour (or `00`), and close
     */
    function pickMinute(minute: string) {
        change(`${parts?.hour ?? '00'}:${minute}`);
        open = false;
    }

    /**
     * empty the value and close
     */
    function clear() {
        change('');
        open = false;
    }

    /**
     * scroll a column so its chosen entry sits in the middle
     */
    function centerChosen(column: HTMLElement) {
        const chosen = column.querySelector<HTMLElement>('[data-chosen]');
        if (chosen) column.scrollTop = chosen.offsetTop - (column.clientHeight - chosen.offsetHeight) / 2;
    }
</script>

{#snippet column(label: string, entries: string[], current: string | undefined, pick: (entry: string) => void)}
    <div class="time-picker-column" role="group" aria-label={label} {@attach centerChosen}>
        {#each entries as entry (entry)}
            <Button type="button" size="sm" variant={entry === current ? 'default' : 'ghost'} class="time-picker-option" data-chosen={entry === current ? '' : undefined} aria-pressed={entry === current} onclick={() => pick(entry)}>
                {entry}
            </Button>
        {/each}
    </div>
{/snippet}

<Popover bind:open>
    <PopoverTrigger>
        {#snippet child({ props })}
            <Button {...props} {id} type="button" variant="outline" class={['time-picker', className]} data-empty={parts ? undefined : ''} aria-invalid={invalid || undefined} aria-label={ariaLabel} {disabled}>
                <Icon name="clock" />
                <span class="time-picker-label">{parts ? `${parts.hour}:${parts.minute}` : (placeholder ?? t('form.pickTime'))}</span>
            </Button>
        {/snippet}
    </PopoverTrigger>
    <PopoverContent class="time-picker-content" align="start">
        <div class="time-picker-columns">
            {@render column(t('form.hours'), HOURS, parts?.hour, pickHour)}
            {@render column(t('form.minutes'), minutes, parts?.minute, pickMinute)}
        </div>
        {#if parts}
            <div class="form-picker-footer">
                <Button type="button" size="sm" variant="ghost" onclick={clear}>{t('form.clear')}</Button>
            </div>
        {/if}
    </PopoverContent>
</Popover>
