<!--
@component
DatesElement — several separate days on the ui Popover and a multiple-mode Calendar (Vueform's Dates element). The value
is the picked days as sorted `Y-m-d` strings (`[]` when none); `min` / `max` take the same form. Picking a day toggles
it and the popover stays open; once `maxDates` days are picked the other days are blocked until one is removed. The
trigger shows the first days as chips and the count of the rest.

```svelte
<DatesElement name="holidays" label={t('shift.fields.holidays')} min="2026-01-01" maxDates={10} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Matcher } from '@/frontend/components/form/controls/calendar';
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Calendar } from '@/frontend/components/form/controls/calendar';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** earliest allowed day, `Y-m-d` */
        min?: string;
        /** latest allowed day, `Y-m-d` */
        max?: string;
        /** the most days that may be picked */
        maxDates?: number;
        /** text while no day is picked; defaults to `form.pickDates` */
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, min, max, maxDates, placeholder }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;

    /**
     * define injection
     */
    const field = useField<string[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * The trigger shows up to CHIP_LIMIT days as chips, then `+n` for the rest.
     */
    const CHIP_LIMIT = 3;
    let open = $state(false);
    const values = $derived(Array.isArray(field.value) ? field.value.filter((item) => parseDate(item) !== undefined) : []);
    const days = $derived(values.map((item) => parseDate(item) as Date));
    const full = $derived(maxDates !== undefined && values.length >= maxDates);
    const format = $derived(new Intl.DateTimeFormat(i18n.locale, { dateStyle: 'medium' }));
    const chips = $derived(values.slice(0, CHIP_LIMIT));
    const rest = $derived(values.length - chips.length);
    const summary = $derived(values.length ? t('form.datesCount', { count: values.length }) : '');
    const blocked = $derived.by(() => {
        const matchers: Matcher[] = [];
        const earliest = parseDate(min);
        const latest = parseDate(max);
        if (earliest) matchers.push({ before: earliest });
        if (latest) matchers.push({ after: latest });
        if (full) matchers.push((date: Date) => !values.includes(formatDate(date)));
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
     * a `Y-m-d` day in the app locale (`10 Des 2026`)
     */
    function display(value: string): string {
        return format.format(parseDate(value) as Date);
    }

    /**
     * store the days sorted and validate them: a calendar has no blur to wait for
     */
    function commit(next: string[]) {
        field.value = [...new Set(next)].sort();
        field.blur();
    }

    /**
     * the calendar toggled a day: keep the picked list, the popover stays open for more
     */
    function pick(next: unknown) {
        commit(Array.isArray(next) ? next.filter((item) => item instanceof Date).map(formatDate) : []);
    }

    /**
     * empty the list and close
     */
    function clear() {
        commit([]);
        open = false;
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <Popover bind:open>
        <PopoverTrigger>
            {#snippet child({ props })}
                <Button
                    {...props}
                    id={field.id}
                    type="button"
                    variant="outline"
                    class="date-picker form-dates"
                    data-empty={values.length ? undefined : ''}
                    aria-invalid={field.error ? true : undefined}
                    disabled={field.disabled}
                >
                    <Icon name="calendar" />
                    {#if values.length}
                        <span class="form-dates-chips">
                            {#each chips as value (value)}
                                <Badge variant="secondary" class="form-dates-chip">{display(value)}</Badge>
                            {/each}
                            {#if rest > 0}<Badge variant="outline" class="form-dates-chip">+{rest}</Badge>{/if}
                        </span>
                    {:else}
                        <span class="date-picker-label">{placeholder ?? t('form.pickDates')}</span>
                    {/if}
                </Button>
            {/snippet}
        </PopoverTrigger>
        <PopoverContent class="date-picker-content" align="start">
            <Calendar mode="multiple" selected={days} onSelect={pick} defaultMonth={days[0]} disabled={blocked} locale={i18n.locale} initialFocus />
            {#if values.length}
                <div class="form-picker-footer form-dates-footer">
                    <span class="form-dates-count">{summary}{#if maxDates !== undefined}&nbsp;/ {maxDates}{/if}</span>
                    <Button type="button" size="sm" variant="ghost" onclick={clear}>{t('form.clear')}</Button>
                </div>
            {/if}
        </PopoverContent>
    </Popover>
</FormField>
