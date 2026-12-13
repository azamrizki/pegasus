<!--
@component
DatePicker — a date field built on the ui Popover and Calendar (never the browser's own date input). The value is a
`Y-m-d` string (`''` when empty), like a native date input, so it fits filters and form payloads unchanged; `min` and
`max` take the same form. Inside an Inertia `<Form>`, `name` submits the value through a hidden input. Picking the
chosen day again clears it.

```svelte
<DatePicker id="{id}-from" bind:value={table.filters.date_from} max={String(table.filters.date_to ?? '')} placeholder={t('log.operator.filter.dateFrom')} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ClassValue } from 'svelte/elements';
    import type { Matcher } from '@/frontend/components/form/controls/calendar';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { Calendar } from '@/frontend/components/form/controls/calendar';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';

    /**
     * define types
     *
     * `value` also takes the null / undefined of a table filter.
     */
    interface Props {
        value?: string | number | boolean | null;
        id?: string;
        name?: string;
        /** text while no date is chosen; defaults to `common.pickDate` */
        placeholder?: string;
        /** earliest allowed day, `Y-m-d` */
        min?: string;
        /** latest allowed day, `Y-m-d` */
        max?: string;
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
        name,
        placeholder,
        min,
        max,
        disabled = false,
        invalid = false,
        'aria-label': ariaLabel,
        class: className,
        onValueChange,
    }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;

    /**
     * define variable
     */
    let open = $state(false);
    const selected = $derived(parseDate(value));
    const label = $derived(selected ? new Intl.DateTimeFormat(i18n.locale, { dateStyle: 'medium' }).format(selected) : '');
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
     * take the picked day (or none, when the chosen day was picked again) and close
     */
    function pick(next: unknown) {
        value = next instanceof Date ? formatDate(next) : '';
        open = false;
        onValueChange?.(value);
    }
</script>

<Popover bind:open>
    <PopoverTrigger>
        {#snippet child({ props })}
            <Button {...props} {id} type="button" variant="outline" class={['date-picker', className]} data-empty={selected ? undefined : ''} aria-invalid={invalid || undefined} aria-label={ariaLabel} {disabled}>
                <Icon name="calendar" />
                <span class="date-picker-label">{label || (placeholder ?? t('common.pickDate'))}</span>
            </Button>
        {/snippet}
    </PopoverTrigger>
    <PopoverContent class="date-picker-content" align="start">
        <Calendar mode="single" {selected} onSelect={pick} defaultMonth={selected} disabled={blocked} locale={i18n.locale} initialFocus />
    </PopoverContent>
</Popover>
{#if name}
    <input type="hidden" {name} value={selected ? formatDate(selected) : ''} />
{/if}
