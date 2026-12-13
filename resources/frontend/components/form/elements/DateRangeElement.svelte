<!--
@component
DateRangeElement — a date range on the ui Popover and a range Calendar (two months from md up). The first day picked
starts a new range, the second one ends it and closes; closing after one day keeps a one-day range. The start goes to
`name`, the end to `endName`, both `Y-m-d` (`''` when empty); the errors of either show under the field.

```svelte
<DateRangeElement name="period_start" endName="period_end" label={t('report.fields.period')} min="2026-01-01" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { DateRange, Matcher } from '@/frontend/components/form/controls/calendar';
    import type { ElementProps } from '@/frontend/types/components/form';

    import { MediaQuery } from 'svelte/reactivity';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Button } from '@/frontend/components/ui/button';
    import { Calendar } from '@/frontend/components/form/controls/calendar';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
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
        /** text while no range is chosen; defaults to `form.pickDateRange` */
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, endName, min, max, placeholder }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;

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
     *
     * `anchor` is the first day picked since the popover opened; until the second pick the calendar shows only it.
     */
    const wide = new MediaQuery('(min-width: 768px)', false);
    let open = $state(false);
    let anchor = $state<Date | null>(null);
    const from = $derived(parseDate(start.value));
    const to = $derived(parseDate(end.value) ?? from);
    const selected = $derived<DateRange | undefined>(anchor ? { from: anchor, to: undefined } : from ? { from, to } : undefined);
    const text = $derived(from && to ? formatRange(from, to) : '');
    const error = $derived(start.error ?? end.error);
    const blocked = $derived.by(() => {
        const matchers: Matcher[] = [];
        const earliest = parseDate(min);
        const latest = parseDate(max);
        if (earliest) matchers.push({ before: earliest });
        if (latest) matchers.push({ after: latest });
        return matchers;
    });

    /**
     * a `Y-m-d` string as a local date, or undefined
     */
    function parseDate(input: unknown): Date | undefined {
        const match = typeof input === 'string' ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(input) : null;
        return match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : undefined;
    }

    /**
     * a local date as `Y-m-d`
     */
    function formatDate(date: Date): string {
        const pad = (part: number) => String(part).padStart(2, '0');
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    }

    /**
     * the range in the app locale (`10 Des 2026 – 14 Jan 2027`)
     */
    function formatRange(first: Date, last: Date): string {
        const format = new Intl.DateTimeFormat(i18n.locale, { dateStyle: 'medium' });
        return first <= last ? format.formatRange(first, last) : format.formatRange(last, first);
    }

    /**
     * write both ends and validate them
     */
    function commit(first: Date | null, last: Date | null) {
        start.value = first ? formatDate(first) : '';
        end.value = last ? formatDate(last) : '';
        start.blur();
        end.blur();
    }

    /**
     * the first pick starts a range, the second one ends it (in either order) and closes
     */
    function pick(_next: unknown, day: Date) {
        if (!anchor) {
            anchor = day;
            return;
        }
        const first = anchor;
        anchor = null;
        commit(first <= day ? first : day, first <= day ? day : first);
        open = false;
    }

    /**
     * closing after a single pick keeps a one-day range
     */
    function openChange(next: boolean) {
        if (next || !anchor) return;
        const day = anchor;
        anchor = null;
        commit(day, day);
    }

    /**
     * empty both ends and close
     */
    function clear() {
        anchor = null;
        commit(null, null);
        open = false;
    }
</script>

<FormField {label} labelFor={start.id} {description} {info} {error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <Popover bind:open onOpenChange={openChange}>
        <PopoverTrigger>
            {#snippet child({ props })}
                <Button {...props} id={start.id} type="button" variant="outline" class="date-picker" data-empty={text ? undefined : ''} aria-invalid={error ? true : undefined} disabled={start.disabled}>
                    <Icon name="calendar" />
                    <span class="date-picker-label">{text || (placeholder ?? t('form.pickDateRange'))}</span>
                </Button>
            {/snippet}
        </PopoverTrigger>
        <PopoverContent class="date-picker-content" align="start">
            <Calendar
                mode="range"
                bind:selected={() => selected, () => {}}
                onSelect={pick}
                defaultMonth={from}
                numberOfMonths={wide.current ? 2 : 1}
                disabled={blocked}
                locale={i18n.locale}
                initialFocus
            />
            {#if from}
                <div class="form-picker-footer">
                    <Button type="button" size="sm" variant="ghost" onclick={clear}>{t('form.clear')}</Button>
                </div>
            {/if}
        </PopoverContent>
    </Popover>
</FormField>
