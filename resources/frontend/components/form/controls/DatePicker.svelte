<!--
@component
DatePicker — a date (or, with `time`, a date and time) typed as text and picked on a calendar panel (never the
browser's own date input). The field shows `DD/MM/YYYY` (`DD/MM/YYYY HH:mm` with `time`) so it can be copied into and
pasted from any other picker; typed text is read on Enter or when the field is left, pasted text at once, in the forms
of lib/form/controls/dates.ts (a pasted range takes its start). Text that is no date keeps the old value and shows
`problem`. The value is a `Y-m-d` string (`Y-m-d H:i:s` with `time`), `''` when empty; `min` and `max` are `Y-m-d`.
Inside an Inertia `<Form>`, `name` submits the value through a hidden input.

Without `time` a click on a day saves and closes (on the chosen day again, clears it); the panel's footer has Today
and Clear. With `time` the panel adds an hour and minute select and saves on Apply; Now saves the current time.

```svelte
<DatePicker id="{id}-from" bind:value={table.filters.date_from} max={String(table.filters.date_to ?? '')} />
<DatePicker id={field.id} bind:value={publishAt} time minuteStep={15} bind:problem />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ClassValue } from 'svelte/elements';
    import type { Matcher } from '@/frontend/components/form/controls/calendar';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';

    import { page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';
    import { currentTime, dateTextFormat, formatDateText, nowIn, outsideBounds, parseIsoValue, parseRangeText, toIsoValue } from '@/frontend/lib/form/controls/dates';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverAnchor, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import { Calendar } from './calendar';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from './input-group';
    import TimeSelect from './TimeSelect.svelte';

    /**
     * define types
     *
     * `value` also takes the null / undefined of a table filter.
     */
    interface Props {
        value?: string | number | boolean | null;
        id?: string;
        name?: string;
        /** text while the field is empty; defaults to the format (`DD/MM/YYYY`) */
        placeholder?: string;
        /** earliest allowed day, `Y-m-d` */
        min?: string;
        /** latest allowed day, `Y-m-d` */
        max?: string;
        /** pick a time of day too; the value becomes `Y-m-d H:i:s` */
        time?: boolean;
        /** minutes between two offered minutes, with `time` */
        minuteStep?: number;
        /** offer the clear button and Clear in the panel */
        clearable?: boolean;
        disabled?: boolean;
        invalid?: boolean;
        /** the message for text that could not be taken, `undefined` while there is none */
        problem?: string;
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
        time = false,
        minuteStep = 5,
        clearable = true,
        disabled = false,
        invalid = false,
        problem = $bindable(),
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

    /**
     * define variable
     *
     * `draft` is the text while it is being typed; `pendingDate` / `pendingTime` are the panel's choice before Apply
     * (with `time`); `fromInput` keeps the focus in the field when a click on it opened the panel.
     */
    let open = $state(false);
    let draft = $state<string | null>(null);
    let month = $state<Date>();
    let pendingDate = $state<Date | null>(null);
    let pendingTime = $state('00:00');
    let anchor = $state<HTMLDivElement | null>(null);
    let fromInput = false;
    const parsed = $derived(parseIsoValue(value));
    const text = $derived(parsed ? formatDateText(parsed.date, time ? (parsed.time ?? '00:00') : null) : '');
    const shown = $derived(draft ?? text);
    const selected = $derived(time ? (pendingDate ?? undefined) : parsed?.date);
    const blocked = $derived.by(() => {
        const matchers: Matcher[] = [];
        const earliest = parseIsoValue(min)?.date;
        const latest = parseIsoValue(max)?.date;
        if (earliest) matchers.push({ before: earliest });
        if (latest) matchers.push({ after: latest });
        return matchers;
    });
    const todayAllowed = $derived(!outsideBounds(nowIn(page.props.timezone), min, max));

    /**
     * save a value (or `''`), drop the typed text and tell the caller
     */
    function write(next: string) {
        draft = null;
        problem = undefined;
        if (next !== (value ?? '')) value = next;
        onValueChange?.(next);
    }

    /**
     * take typed or pasted text: empty clears, a date (or a range's start) is saved, anything else sets `problem`
     */
    function take(raw: string): boolean {
        const clean = raw.trim();
        if (!clean) {
            write('');
            return true;
        }
        const read = parseRangeText(clean, i18n.locale)?.start;
        if (!read) {
            problem = t('form.date.invalid', { format: dateTextFormat(time) });
            return false;
        }
        if (outsideBounds(read.date, min, max)) {
            problem = t('form.date.outOfRange');
            return false;
        }
        write(toIsoValue(read.date, time ? (read.time ?? parsed?.time ?? '00:00') : null));
        return true;
    }

    /**
     * open the panel on the saved day (or today)
     */
    function prepare() {
        pendingDate = parsed?.date ?? null;
        pendingTime = parsed?.time ?? '00:00';
        month = parsed?.date ?? nowIn(page.props.timezone);
    }

    /**
     * the trigger opened or anything closed the panel
     */
    function openChange(next: boolean) {
        if (next) prepare();
    }

    /**
     * a click in the field opens the panel and leaves the caret where it is
     */
    function openFromInput() {
        if (open || disabled) return;
        prepare();
        fromInput = true;
        open = true;
    }

    /**
     * the typed text so far; a readable day moves the panel to it
     */
    function handleInput(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        draft = event.currentTarget.value;
        problem = undefined;
        const read = parseRangeText(draft, i18n.locale)?.start;
        if (!read || !open) return;
        month = read.date;
        if (time) {
            pendingDate = read.date;
            if (read.time) pendingTime = read.time;
        }
    }

    /**
     * a pasted date (or range) is taken at once; other text pastes as typed text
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
        toast.success(t('form.date.pasted'), text);
    }

    /**
     * Enter takes the typed text, Escape drops it, Alt+Down or Down opens the panel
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
            prepare();
            open = true;
        }
    }

    /**
     * leaving the field takes the typed text
     */
    function handleBlur() {
        if (draft !== null) take(draft);
    }

    /**
     * a day picked: saved and closed, or (with `time`) held until Apply
     */
    function pick(next: unknown, day: Date) {
        if (time) {
            pendingDate = day;
            return;
        }
        write(next instanceof Date ? toIsoValue(next) : '');
        open = false;
    }

    /**
     * Today (or, with `time`, Now) saves at once, told in the display timezone like every date the app shows
     */
    function pickNow() {
        const now = nowIn(page.props.timezone);
        write(toIsoValue(now, time ? currentTime(now, minuteStep) : null));
        open = false;
    }

    /**
     * Apply saves the panel's day and time
     */
    function apply() {
        if (!pendingDate) return;
        write(toIsoValue(pendingDate, pendingTime));
        open = false;
    }

    /**
     * empty the value and close
     */
    function clear() {
        write('');
        open = false;
    }

    /**
     * a click in the field (or on its buttons) keeps the panel open
     */
    function interactOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        if (anchor?.contains(event.target as Node)) event.preventDefault();
    }

    /**
     * the panel opened from a click in the field leaves the focus there
     */
    function openAutoFocus(event: Event) {
        if (fromInput) event.preventDefault();
        fromInput = false;
    }
</script>

<Popover bind:open onOpenChange={openChange}>
    <PopoverAnchor bind:ref={anchor} class="date-input-anchor">
        <InputGroup class={['date-input', className]} data-disabled={disabled ? '' : undefined}>
            <InputGroupInput
                {id}
                type="text"
                value={shown}
                placeholder={placeholder ?? dateTextFormat(time)}
                autocomplete="off"
                spellcheck={false}
                {disabled}
                aria-label={ariaLabel}
                aria-invalid={invalid || problem ? true : undefined}
                class="date-input-text"
                onclick={openFromInput}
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
                <PopoverTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton {...props} size="icon-xs" {disabled} aria-label={t('form.date.open')} title={t('form.date.open')}>
                            <Icon name="calendar" />
                        </InputGroupButton>
                    {/snippet}
                </PopoverTrigger>
            </InputGroupAddon>
        </InputGroup>
    </PopoverAnchor>
    <PopoverContent class="date-picker-content" align="start" collisionPadding={8} onInteractOutside={interactOutside} onOpenAutoFocus={openAutoFocus}>
        <Calendar mode="single" {selected} onSelect={pick} bind:month disabled={blocked} locale={i18n.locale} />
        {#if time}
            <div class="date-panel-time">
                <TimeSelect label={t('form.date.time')} value={pendingTime} {minuteStep} onValueChange={(next) => (pendingTime = next)} />
            </div>
        {/if}
        <div class="date-panel-footer">
            <Button type="button" size="sm" variant="ghost" disabled={!todayAllowed} onclick={pickNow}>{time ? t('form.date.now') : t('form.date.today')}</Button>
            {#if clearable && text}
                <Button type="button" size="sm" variant="ghost" onclick={clear}>{t('form.clear')}</Button>
            {/if}
            {#if time}
                <Button type="button" size="sm" class="date-panel-apply" disabled={!pendingDate} onclick={apply}>{t('form.date.apply')}</Button>
            {/if}
        </div>
    </PopoverContent>
</Popover>
{#if name}
    <input type="hidden" {name} value={parsed ? toIsoValue(parsed.date, time ? (parsed.time ?? '00:00') : null) : ''} />
{/if}
