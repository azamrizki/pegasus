<!--
@component
DateRangePicker — a date range typed as text and picked on a panel: quick ranges (`presets`) on the left, two calendars,
the chosen range with its day count, and Cancel / Apply. The field shows `DD/MM/YYYY - DD/MM/YYYY` (with ` HH:mm` after
each day with `time`) so it can be copied into and pasted from any other picker; typed text is read on Enter or when
the field is left, pasted text at once, in the forms of lib/form/controls/dates.ts (one pasted day is a one-day range).
Text that is no range keeps the old value and shows `problem`. In the panel the first click marks the start, the
pointer previews the range and the second click marks the end (in either order); nothing is saved before Apply. On a
phone the panel is a bottom sheet with the presets as chips and one calendar.

`start` and `end` are `Y-m-d` strings (`Y-m-d H:i:s` with `time`: the start defaults to 00:00, the end to 23:59), both
`''` when empty; `min` / `max` are `Y-m-d`.

```svelte
<DateRangePicker id={start.id} bind:start={from} bind:end={to} min="2026-01-01" bind:problem />
<DateRangePicker bind:start={from} bind:end={to} time presets={['today', 'last7', 'thisMonth']} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ClassValue } from 'svelte/elements';
    import type { DateRange, Matcher } from '@/frontend/components/form/controls/calendar';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import type { DatePreset, DatePresetKey, DateTimeParts } from '@/frontend/lib/form/controls/dates';

    import { page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useIsMobile } from '@/frontend/composables/useIsMobile.svelte';
    import { useToast } from '@/frontend/composables/useToast';
    import {
        countDays,
        DATE_PRESETS,
        datePresets,
        dateTextFormat,
        formatDateText,
        nowIn,
        outsideBounds,
        parseIsoValue,
        parseRangeText,
        sameDay,
        toIsoValue,
    } from '@/frontend/lib/form/controls/dates';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverAnchor, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/frontend/components/ui/sheet';
    import { Calendar } from './calendar';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from './input-group';
    import TimeSelect from './TimeSelect.svelte';

    /**
     * define types
     */
    interface Props {
        /** the first day, `Y-m-d` (`Y-m-d H:i:s` with `time`) */
        start?: string | null;
        /** the last day, in the same form */
        end?: string | null;
        id?: string;
        /** text while the field is empty; defaults to the format */
        placeholder?: string;
        /** earliest allowed day, `Y-m-d` */
        min?: string;
        /** latest allowed day, `Y-m-d` */
        max?: string;
        /** pick a start and an end time too */
        time?: boolean;
        /** minutes between two offered minutes, with `time` */
        minuteStep?: number;
        /** the quick ranges offered: all of them (`true`), none (`false`) or these, in this order */
        presets?: boolean | DatePresetKey[];
        /** offer the clear button */
        clearable?: boolean;
        disabled?: boolean;
        invalid?: boolean;
        /** the message for text that could not be taken, `undefined` while there is none */
        problem?: string;
        /** the title of the phone sheet */
        title?: string;
        'aria-label'?: string;
        class?: ClassValue;
        onValueChange?: (start: string, end: string) => void;
    }

    /**
     * define props
     */
    let {
        start = $bindable(''),
        end = $bindable(''),
        id,
        placeholder,
        min,
        max,
        time = false,
        minuteStep = 1,
        presets = true,
        clearable = true,
        disabled = false,
        invalid = false,
        problem = $bindable(),
        title,
        'aria-label': ariaLabel,
        class: className,
        onValueChange,
    }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;
    const toast = useToast();
    const mobile = useIsMobile();

    /**
     * define variable
     *
     * The panel works on its own copy (`from`, `to`, the times) until Apply. `anchor` is the first day of a pick in
     * progress and `hover` the day under the pointer while the end is still open. `fromInput` keeps the focus in the
     * field when a click on it opened the panel.
     */
    let open = $state(false);
    let draft = $state<string | null>(null);
    let month = $state<Date>();
    let from = $state<Date | null>(null);
    let to = $state<Date | null>(null);
    let anchor = $state<Date | null>(null);
    let hover = $state<Date | null>(null);
    let startTime = $state('00:00');
    let endTime = $state('23:59');
    let offered = $state<DatePreset[]>([]);
    let anchorNode = $state<HTMLDivElement | null>(null);
    let fromInput = false;

    const first = $derived(parseIsoValue(start));
    const last = $derived(parseIsoValue(end) ?? first);
    const text = $derived(first && last ? `${display(first.date, first.time, '00:00')} - ${display(last.date, last.time, '23:59')}` : '');
    const shown = $derived(draft ?? text);
    const selected = $derived.by<DateRange | undefined>(() => {
        if (anchor) return hover ? ordered(anchor, hover) : { from: anchor, to: anchor };
        return from && to ? { from, to } : undefined;
    });
    const active = $derived(offered.find((preset) => sameDay(preset.from, from) && sameDay(preset.to, to))?.key ?? 'custom');
    const complete = $derived(!!from && !!to && !anchor);
    const blocked = $derived.by(() => {
        const matchers: Matcher[] = [];
        const earliest = parseIsoValue(min)?.date;
        const latest = parseIsoValue(max)?.date;
        if (earliest) matchers.push({ before: earliest });
        if (latest) matchers.push({ after: latest });
        return matchers;
    });

    /**
     * a day as the field shows it, with its time (or the fallback) when the range has times
     */
    function display(date: Date, at: string | null, fallback: string): string {
        return formatDateText(date, time ? (at ?? fallback) : null);
    }

    /**
     * two days as a range in order
     */
    function ordered(one: Date, other: Date): DateRange {
        return one <= other ? { from: one, to: other } : { from: other, to: one };
    }

    /**
     * the first month shown: the end sits in the second calendar unless the start is earlier still
     */
    function firstMonth(day: Date | null, endDay: Date | null): Date {
        const base = day ?? endDay ?? nowIn(page.props.timezone);
        if (mobile.matches || !endDay) return new Date(base.getFullYear(), base.getMonth(), 1);
        const beforeEnd = new Date(endDay.getFullYear(), endDay.getMonth() - 1, 1);
        const startMonth = new Date(base.getFullYear(), base.getMonth(), 1);
        return startMonth < beforeEnd ? startMonth : beforeEnd;
    }

    /**
     * save both ends (or empty them), drop the typed text and tell the caller
     */
    function write(head: DateTimeParts | null, tail: DateTimeParts | null) {
        draft = null;
        problem = undefined;
        const nextStart = head ? toIsoValue(head.date, time ? (head.time ?? '00:00') : null) : '';
        const nextEnd = tail ? toIsoValue(tail.date, time ? (tail.time ?? '23:59') : null) : '';
        if (nextStart !== (start ?? '')) start = nextStart;
        if (nextEnd !== (end ?? '')) end = nextEnd;
        onValueChange?.(nextStart, nextEnd);
    }

    /**
     * take typed or pasted text: empty clears, a range (or one day) is saved, anything else sets `problem`
     */
    function take(raw: string): boolean {
        const clean = raw.trim();
        if (!clean) {
            write(null, null);
            return true;
        }
        const read = parseRangeText(clean, i18n.locale);
        if (!read) {
            problem = t('form.date.invalid', { format: dateTextFormat(time) });
            return false;
        }
        if (outsideBounds(read.start.date, min, max) || outsideBounds(read.end.date, min, max)) {
            problem = t('form.date.outOfRange');
            return false;
        }
        // one pasted day runs from its time (or 00:00) to the end of that day
        write(read.start, read.start === read.end ? { date: read.end.date, time: null } : read.end);
        return true;
    }

    /**
     * fill the panel from the saved range
     */
    function prepare() {
        from = first?.date ?? null;
        to = last?.date ?? null;
        anchor = null;
        hover = null;
        startTime = first?.time ?? '00:00';
        endTime = last?.time ?? '23:59';
        offered = presets === false ? [] : datePresets(nowIn(page.props.timezone), presets === true ? DATE_PRESETS : presets);
        month = firstMonth(from, to);
    }

    /**
     * open the panel (from the trigger, a key or a click in the field)
     */
    function show(keepFocus = false) {
        if (open || disabled) return;
        prepare();
        fromInput = keepFocus;
        open = true;
    }

    /**
     * the popover trigger opened the panel
     */
    function openChange(next: boolean) {
        if (next) prepare();
    }

    /**
     * the typed text so far; a readable range moves the panel to it
     */
    function handleInput(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        draft = event.currentTarget.value;
        problem = undefined;
        const read = parseRangeText(draft, i18n.locale);
        if (!read || !open) return;
        from = read.start.date;
        to = read.end.date;
        anchor = null;
        if (read.start.time) startTime = read.start.time;
        if (read.end.time && read.start !== read.end) endTime = read.end.time;
        month = firstMonth(from, to);
    }

    /**
     * a pasted range (or day) is taken at once; other text pastes as typed text
     */
    function handlePaste(event: ClipboardEvent & { currentTarget: EventTarget & HTMLInputElement }) {
        const pasted = event.clipboardData?.getData('text') ?? '';
        if (!parseRangeText(pasted, i18n.locale)) return;
        event.preventDefault();
        if (!take(pasted)) {
            draft = pasted.trim();
            return;
        }
        open = false;
        toast.success(t('form.date.pastedRange'), text);
    }

    /**
     * Enter takes the typed text, Escape drops it, Down opens the panel
     */
    function handleKeydown(event: KeyboardEvent) {
        if (event.key === 'Enter' && draft !== null) {
            event.preventDefault();
            if (take(draft)) open = false;
        } else if (event.key === 'Escape' && draft !== null) {
            draft = null;
            problem = undefined;
        } else if (event.key === 'ArrowDown' && !open) {
            event.preventDefault();
            show();
        }
    }

    /**
     * leaving the field takes the typed text
     */
    function handleBlur() {
        if (draft !== null) take(draft);
    }

    /**
     * the first click marks the start, the second the end
     */
    function pick(_next: unknown, day: Date) {
        if (!anchor) {
            anchor = day;
            hover = null;
            from = day;
            to = null;
            return;
        }
        const range = ordered(anchor, day);
        from = range.from ?? null;
        to = range.to ?? null;
        anchor = null;
        hover = null;
    }

    /**
     * the pointer over a day previews the range while its end is open
     */
    function preview(day: Date) {
        if (anchor) hover = day;
    }

    /**
     * a quick range fills the panel (saved on Apply)
     */
    function choose(preset: DatePreset) {
        from = preset.from;
        to = preset.to;
        anchor = null;
        hover = null;
        startTime = '00:00';
        endTime = '23:59';
        month = firstMonth(from, to);
    }

    /**
     * Custom range starts a new pick on the calendars
     */
    function custom() {
        from = null;
        to = null;
        anchor = null;
        hover = null;
    }

    /**
     * Apply saves the panel's range
     */
    function apply() {
        if (!from || !to || anchor) return;
        write({ date: from, time: startTime }, { date: to, time: endTime });
        open = false;
    }

    /**
     * empty both ends
     */
    function clear() {
        write(null, null);
        open = false;
    }

    /**
     * a click in the field (or on its buttons) keeps the panel open
     */
    function interactOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        if (anchorNode?.contains(event.target as Node)) event.preventDefault();
    }

    /**
     * the panel opened from a click in the field leaves the focus there
     */
    function openAutoFocus(event: Event) {
        if (fromInput) event.preventDefault();
        fromInput = false;
    }

    /**
     * whether a quick range reaches past `min` / `max`
     */
    function outside(preset: DatePreset): boolean {
        return outsideBounds(preset.from, min, max) || outsideBounds(preset.to, min, max);
    }
</script>

{#snippet field(trigger: Snippet)}
    <InputGroup class={['date-input', className]} data-disabled={disabled ? '' : undefined}>
        <InputGroupInput
            {id}
            type="text"
            value={shown}
            placeholder={placeholder ?? `${dateTextFormat(time)} - ${dateTextFormat(time)}`}
            autocomplete="off"
            spellcheck={false}
            {disabled}
            aria-label={ariaLabel}
            aria-invalid={invalid || problem ? true : undefined}
            class="date-input-text"
            onclick={() => !mobile.matches && show(true)}
            oninput={handleInput}
            onpaste={handlePaste}
            onkeydown={handleKeydown}
            onblur={handleBlur}
        />
        <InputGroupAddon align="inline-end">
            {#if clearable && text && !disabled}
                <InputGroupButton size="icon-xs" aria-label={t('form.clear')} title={t('form.clear')} onclick={clear}>
                    <Icon name="x" />
                </InputGroupButton>
            {/if}
            {@render trigger()}
        </InputGroupAddon>
    </InputGroup>
{/snippet}

{#snippet panel(compact: boolean)}
    <div class="date-range-panel" data-compact={compact ? '' : undefined}>
        {#if offered.length}
            <div class="date-range-presets" role="group" aria-label={t('form.date.presets')}>
                {#each offered as preset (preset.key)}
                    <button type="button" class="date-range-preset" data-active={active === preset.key ? '' : undefined} disabled={outside(preset)} onclick={() => choose(preset)}>
                        {t(`form.date.preset.${preset.key}`)}
                    </button>
                {/each}
                <button type="button" class="date-range-preset date-range-preset-custom" data-active={active === 'custom' ? '' : undefined} onclick={custom}>
                    {t('form.date.preset.custom')}
                </button>
            </div>
        {/if}
        <div class="date-range-main">
            <Calendar
                mode="range"
                bind:selected={() => selected, () => {}}
                onSelect={pick}
                onDayMouseEnter={preview}
                bind:month
                numberOfMonths={compact ? 1 : 2}
                disabled={blocked}
                locale={i18n.locale}
            />
            {#if time}
                <div class="date-panel-time date-range-times">
                    <TimeSelect label={t('form.date.start')} value={startTime} {minuteStep} onValueChange={(next) => (startTime = next)} />
                    <TimeSelect label={t('form.date.end')} value={endTime} {minuteStep} onValueChange={(next) => (endTime = next)} />
                </div>
            {/if}
        </div>
    </div>
    <div class="date-panel-footer date-range-footer">
        <span class="date-range-summary">
            {#if complete && from && to}
                {display(from, startTime, '00:00')} - {display(to, endTime, '23:59')}
                <span class="date-range-days">· {t('form.date.days', { count: countDays(from, to) })}</span>
            {:else if anchor}
                {display(anchor, startTime, '00:00')} -
                <span class="date-range-days">{t('form.date.pickEnd')}</span>
            {:else}
                <span class="date-range-days">{t('form.date.pickStart')}</span>
            {/if}
        </span>
        <Button type="button" size="sm" variant="ghost" onclick={() => (open = false)}>{t('form.date.cancel')}</Button>
        <Button type="button" size="sm" disabled={!complete} onclick={apply}>{t('form.date.apply')}</Button>
    </div>
{/snippet}

{#if mobile.matches}
    {#snippet sheetTrigger()}
        <InputGroupButton size="icon-xs" {disabled} aria-label={t('form.date.open')} title={t('form.date.open')} onclick={() => show()}>
            <Icon name="calendar" />
        </InputGroupButton>
    {/snippet}
    {@render field(sheetTrigger)}
    <Sheet bind:open>
        <SheetContent side="bottom" class="date-range-sheet" showCloseButton={false}>
            <SheetHeader class="sr-only">
                <SheetTitle>{title ?? t('form.pickDateRange')}</SheetTitle>
            </SheetHeader>
            {@render panel(true)}
        </SheetContent>
    </Sheet>
{:else}
    {#snippet popoverTrigger()}
        <PopoverTrigger>
            {#snippet child({ props })}
                <InputGroupButton {...props} size="icon-xs" {disabled} aria-label={t('form.date.open')} title={t('form.date.open')}>
                    <Icon name="calendar" />
                </InputGroupButton>
            {/snippet}
        </PopoverTrigger>
    {/snippet}
    <Popover bind:open onOpenChange={openChange}>
        <PopoverAnchor bind:ref={anchorNode} class="date-input-anchor">
            {@render field(popoverTrigger)}
        </PopoverAnchor>
        <PopoverContent class="date-picker-content date-range-content" align="start" collisionPadding={8} onInteractOutside={interactOutside} onOpenAutoFocus={openAutoFocus}>
            {@render panel(false)}
        </PopoverContent>
    </Popover>
{/if}
