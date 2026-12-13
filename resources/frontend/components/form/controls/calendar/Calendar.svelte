<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { ButtonVariant } from '@/frontend/components/ui/button';
    import type {
        CalendarClassNames,
        CalendarComponents,
        CalendarDay,
        CalendarMode,
        CalendarSelected,
        CaptionLayout,
        DropdownOption,
        Formatters,
        Labels,
        Matcher,
        Modifiers,
    } from '@/frontend/types/components/form/controls/calendar';
    import type { MoveBy, MoveDir } from '@/frontend/lib/core/composables/useCalendar.svelte';

    import { useCalendar } from '@/frontend/lib/core/composables/useCalendar.svelte';
    import { Icon } from '@/frontend/components/ui/icon';

    import CalendarDayButton from './CalendarDayButton.svelte';

    import { addDays, DateLib } from '@/frontend/lib/form/controls/calendar/dateLib';

    /**
     * define types
     *
     * The DayPicker props the shadcn Calendar passes through, with react-day-picker's names and defaults. `locale`
     * is a BCP 47 tag and `calendar` an Intl calendar id (react-day-picker takes date-fns locale objects and
     * calendar-specific entry points instead). `initialFocus` is accepted and ignored, as in react-day-picker v9.
     */
    type DayHandler = (date: Date, modifiers: Modifiers, event: Event) => void;

    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'dir' | 'hidden' | 'onselect'> {
        mode?: CalendarMode;
        selected?: CalendarSelected;
        onSelect?: (selected: CalendarSelected, triggerDate: Date, modifiers: Modifiers, event: Event) => void;
        required?: boolean;
        min?: number;
        max?: number;
        excludeDisabled?: boolean;
        resetOnSelect?: boolean;
        month?: Date;
        defaultMonth?: Date;
        onMonthChange?: (month: Date) => void;
        startMonth?: Date;
        endMonth?: Date;
        numberOfMonths?: number;
        captionLayout?: CaptionLayout;
        showOutsideDays?: boolean;
        fixedWeeks?: boolean;
        ISOWeek?: boolean;
        showWeekNumber?: boolean;
        hideWeekdays?: boolean;
        hideNavigation?: boolean;
        disableNavigation?: boolean;
        pagedNavigation?: boolean;
        reverseMonths?: boolean;
        reverseYears?: boolean;
        disabled?: Matcher | Matcher[];
        hidden?: Matcher | Matcher[];
        modifiers?: Record<string, Matcher | Matcher[] | undefined>;
        modifiersClassNames?: Record<string, string>;
        today?: Date;
        locale?: string;
        calendar?: string;
        numerals?: string;
        weekStartsOn?: 0 | 1 | 2 | 3 | 4 | 5 | 6;
        firstWeekContainsDate?: 1 | 4;
        timeZone?: string;
        dir?: 'ltr' | 'rtl';
        autoFocus?: boolean;
        initialFocus?: boolean;
        buttonVariant?: ButtonVariant;
        formatters?: Partial<Formatters>;
        labels?: Partial<Labels>;
        classNames?: CalendarClassNames;
        components?: CalendarComponents;
        onDayClick?: DayHandler;
        onDayFocus?: DayHandler;
        onDayBlur?: DayHandler;
        onDayKeyDown?: DayHandler;
        onDayMouseEnter?: DayHandler;
        onDayMouseLeave?: DayHandler;
        onPrevClick?: (month: Date) => void;
        onNextClick?: (month: Date) => void;
        footer?: Snippet;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let {
        mode,
        selected = $bindable(),
        onSelect,
        required,
        min,
        max,
        excludeDisabled,
        resetOnSelect,
        month = $bindable(),
        defaultMonth,
        onMonthChange,
        startMonth,
        endMonth,
        numberOfMonths = 1,
        captionLayout = 'label',
        showOutsideDays = true,
        fixedWeeks,
        ISOWeek,
        showWeekNumber,
        hideWeekdays,
        hideNavigation,
        disableNavigation,
        pagedNavigation,
        reverseMonths,
        reverseYears,
        disabled,
        hidden,
        modifiers: customModifiers,
        modifiersClassNames,
        today,
        locale,
        calendar: calendarSystem,
        numerals,
        weekStartsOn,
        firstWeekContainsDate,
        timeZone,
        dir,
        autoFocus,
        initialFocus: _initialFocus,
        buttonVariant = 'ghost',
        formatters,
        labels,
        classNames,
        components,
        onDayClick,
        onDayFocus,
        onDayBlur,
        onDayKeyDown,
        onDayMouseEnter,
        onDayMouseLeave,
        onPrevClick,
        onNextClick,
        footer,
        ref = $bindable(null),
        class: className,
        ...rest
    }: Props = $props();

    /**
     * define variable
     *
     * Formatters and labels default to react-day-picker's English ones, with shadcn's short month dropdown names.
     */
    const lib = $derived(new DateLib({ locale, calendar: calendarSystem, numerals, weekStartsOn, firstWeekContainsDate, timeZone }));
    const todayDate = $derived(today ?? lib.today());

    const format: Formatters = $derived({
        formatCaption: (date) => lib.formatMonthYear(date),
        formatDay: (date) => lib.format(date, 'd'),
        formatMonthDropdown: (date) => lib.monthName(date, 'short'),
        formatYearDropdown: (date) => lib.formatYear(date),
        formatWeekdayName: (date) => lib.weekdayShort(date),
        formatWeekNumber: (week) => lib.formatNumber(week < 10 ? `0${week}` : week),
        formatWeekNumberHeader: () => '',
        ...formatters,
    });

    const label: Labels = $derived({
        labelDayButton: (date, modifiers) => `${modifiers.today ? 'Today, ' : ''}${lib.format(date, 'PPPP')}${modifiers.selected ? ', selected' : ''}`,
        labelGridcell: (date, modifiers) => `${modifiers.today ? 'Today, ' : ''}${lib.format(date, 'PPPP')}`,
        labelGrid: (date) => lib.formatMonthYear(date),
        labelMonthDropdown: () => 'Choose the Month',
        labelYearDropdown: () => 'Choose the Year',
        labelNav: () => '',
        labelPrevious: () => 'Go to the Previous Month',
        labelNext: () => 'Go to the Next Month',
        labelWeekday: (date) => lib.format(date, 'cccc'),
        labelWeekNumber: (week) => `Week ${week}`,
        labelWeekNumberHeader: () => 'Week Number',
        ...labels,
    });

    const cls = $derived(classNames ?? {});
    const DayButton = $derived(components?.DayButton ?? CalendarDayButton);
    const isInteractive = $derived(mode !== undefined || onDayClick !== undefined);
    const hasDropdowns = $derived(captionLayout.startsWith('dropdown'));

    const weekdays = $derived.by(() => {
        const start = lib.startOfWeek(todayDate, ISOWeek ? 1 : lib.weekStartsOn);
        return Array.from({ length: 7 }, (_, index) => addDays(start, index));
    });

    /**
     * define initialization
     */
    const calendar = useCalendar(() => ({
        dateLib: lib,
        today: todayDate,
        mode,
        selected,
        required,
        min,
        max,
        excludeDisabled,
        resetOnSelect,
        month,
        defaultMonth,
        startMonth,
        endMonth,
        captionLayout,
        numberOfMonths,
        fixedWeeks,
        ISOWeek,
        showOutsideDays,
        reverseMonths,
        pagedNavigation,
        disableNavigation,
        autoFocus,
        disabled,
        hidden,
        modifiers: customModifiers,
        onSelect: (next, triggerDate, modifiers, event) => {
            selected = next;
            onSelect?.(next, triggerDate, modifiers, event);
        },
        onMonthChange: (next) => {
            month = next;
            onMonthChange?.(next);
        },
    }));

    /**
     * the td classes: the day class, then one class per active modifier in react-day-picker's order
     */
    function dayClasses(modifiers: Modifiers): string[] {
        const result = ['ui-calendar-day', 'group/day', 'rdp-day', cls.day ?? ''];
        for (const [name, active] of Object.entries(modifiers)) {
            if (active !== true) continue;
            const custom = modifiersClassNames?.[name];
            if (custom) result.push(custom);
            else if (['focused', 'disabled', 'hidden', 'outside', 'today', 'selected', 'range_start', 'range_middle', 'range_end'].includes(name)) {
                result.push(`rdp-${name}`, cls[name as keyof typeof cls] ?? '');
            }
        }
        return result.filter(Boolean);
    }

    /**
     * go one page back
     */
    function handlePrevious() {
        const target = calendar.previousMonth;
        if (!target) return;
        calendar.goToMonth(target);
        onPrevClick?.(target);
    }

    /**
     * go one page forward
     */
    function handleNext() {
        const target = calendar.nextMonth;
        if (!target) return;
        calendar.goToMonth(target);
        onNextClick?.(target);
    }

    /**
     * a click focuses the day and, unless it is disabled, updates the selection
     */
    function handleDayClick(day: CalendarDay, modifiers: Modifiers, event: MouseEvent) {
        event.preventDefault();
        event.stopPropagation();
        calendar.setFocused(day);
        if (modifiers.disabled) return;
        calendar.select(day.date, modifiers, event);
        onDayClick?.(day.date, modifiers, event);
    }

    /**
     * react-day-picker's grid keys: arrows by day and week (Shift: month and year), PageUp/PageDown by month
     * (Shift: year), Home/End to the week's ends; left and right swap in RTL
     */
    function handleDayKeyDown(day: CalendarDay, modifiers: Modifiers, event: KeyboardEvent) {
        const rtl = dir === 'rtl';
        const keys: Record<string, [MoveBy, MoveDir]> = {
            ArrowLeft: [event.shiftKey ? 'month' : 'day', rtl ? 'after' : 'before'],
            ArrowRight: [event.shiftKey ? 'month' : 'day', rtl ? 'before' : 'after'],
            ArrowDown: [event.shiftKey ? 'year' : 'week', 'after'],
            ArrowUp: [event.shiftKey ? 'year' : 'week', 'before'],
            PageUp: [event.shiftKey ? 'year' : 'month', 'before'],
            PageDown: [event.shiftKey ? 'year' : 'month', 'after'],
            Home: ['startOfWeek', 'before'],
            End: ['endOfWeek', 'after'],
        };
        const move = keys[event.key];
        if (move) {
            event.preventDefault();
            event.stopPropagation();
            calendar.moveFocus(...move);
        }
        onDayKeyDown?.(day.date, modifiers, event);
    }

    /**
     * a dropdown changes the month (or year) of the displayed month
     */
    function handleDropdown(date: Date, kind: 'month' | 'year', event: Event & { currentTarget: HTMLSelectElement }) {
        const value = Number(event.currentTarget.value);
        const start = lib.startOfMonth(date);
        calendar.goToMonth(kind === 'month' ? lib.setMonth(start, value) : lib.setYear(start, value));
    }
</script>

{#snippet dropdown(date: Date, kind: 'month' | 'year', options: DropdownOption[], value: number)}
    <span data-disabled={String(Boolean(disableNavigation))} class={['ui-calendar-dropdown-root', 'rdp-dropdown_root', cls.dropdown_root]}>
        <select
            class={['ui-calendar-dropdown', 'rdp-dropdown', kind === 'month' ? 'rdp-months_dropdown' : 'rdp-years_dropdown', cls.dropdown, kind === 'month' ? cls.months_dropdown : cls.years_dropdown]}
            aria-label={kind === 'month' ? label.labelMonthDropdown() : label.labelYearDropdown()}
            disabled={disableNavigation || undefined}
            value={String(value)}
            onchange={(event) => handleDropdown(date, kind, event)}
        >
            {#each options as option (option.value)}
                <option value={String(option.value)} disabled={option.disabled || undefined}>{option.label}</option>
            {/each}
        </select><span class={['ui-calendar-caption-label', 'rdp-caption_label', cls.caption_label]} aria-hidden="true"
            >{options.find((option) => option.value === value)?.label}<Icon name="chevron-down" size={18} class={['ui-calendar-chevron', 'rdp-chevron', cls.chevron]} /></span
        >
    </span>
{/snippet}

{#snippet monthControl(date: Date)}
    {#if captionLayout === 'dropdown' || captionLayout === 'dropdown-months'}
        {@render dropdown(date, 'month', calendar.monthOptions(date, format.formatMonthDropdown), lib.getMonth(date))}
    {:else}
        <span>{format.formatMonthDropdown(date)}</span>
    {/if}
{/snippet}

{#snippet yearControl(date: Date)}
    {#if captionLayout === 'dropdown' || captionLayout === 'dropdown-years'}
        {@render dropdown(date, 'year', calendar.yearOptions(format.formatYearDropdown, reverseYears), lib.getYear(date))}
    {:else}
        <span>{format.formatYearDropdown(date)}</span>
    {/if}
{/snippet}

<div
    bind:this={ref}
    data-slot="calendar"
    class={['ui-calendar', 'rdp-root', 'group/calendar', cls.root, className]}
    {dir}
    data-mode={mode}
    data-required={required === undefined ? undefined : String(required)}
    data-multiple-months={numberOfMonths > 1 || undefined}
    data-week-numbers={showWeekNumber || undefined}
    {...rest}
>
    <div class={['ui-calendar-months', 'rdp-months', cls.months]}>
        {#if !hideNavigation}
            <nav class={['ui-calendar-nav', 'rdp-nav', cls.nav]} aria-label={label.labelNav()}>
                <button
                    type="button"
                    class={['ui-button', 'ui-calendar-button-previous', 'rdp-button_previous', cls.button_previous]}
                    data-variant={buttonVariant}
                    tabindex={calendar.previousMonth ? undefined : -1}
                    aria-disabled={calendar.previousMonth ? undefined : true}
                    aria-label={label.labelPrevious(calendar.previousMonth)}
                    onclick={handlePrevious}
                >
                    <Icon name="chevron-left" class={['ui-calendar-chevron', 'rdp-chevron', cls.chevron]} />
                </button>
                <button
                    type="button"
                    class={['ui-button', 'ui-calendar-button-next', 'rdp-button_next', cls.button_next]}
                    data-variant={buttonVariant}
                    tabindex={calendar.nextMonth ? undefined : -1}
                    aria-disabled={calendar.nextMonth ? undefined : true}
                    aria-label={label.labelNext(calendar.nextMonth)}
                    onclick={handleNext}
                >
                    <Icon name="chevron-right" class={['ui-calendar-chevron', 'rdp-chevron', cls.chevron]} />
                </button>
            </nav>
        {/if}
        {#each calendar.months as calendarMonth (calendarMonth.date.getTime())}
            <div class={['ui-calendar-month', 'rdp-month', cls.month]}>
                <div class={['ui-calendar-month-caption', 'rdp-month_caption', cls.month_caption]}>
                    {#if hasDropdowns}
                        <div class={['ui-calendar-dropdowns', 'rdp-dropdowns', cls.dropdowns]}>
                            {#if lib.yearFirst}
                                {@render yearControl(calendarMonth.date)}
                                {@render monthControl(calendarMonth.date)}
                            {:else}
                                {@render monthControl(calendarMonth.date)}
                                {@render yearControl(calendarMonth.date)}
                            {/if}
                            <span class="ui-calendar-caption-status" role="status" aria-live="polite">{format.formatCaption(calendarMonth.date)}</span>
                        </div>
                    {:else}
                        <span class={['ui-calendar-caption-label', 'rdp-caption_label', cls.caption_label]} role="status" aria-live="polite">
                            {format.formatCaption(calendarMonth.date)}
                        </span>
                    {/if}
                </div>
                <table
                    role="grid"
                    aria-multiselectable={mode === 'multiple' || mode === 'range'}
                    aria-label={label.labelGrid(calendarMonth.date) || undefined}
                    class={['ui-calendar-month-grid', 'rdp-month_grid', cls.month_grid]}
                >
                    {#if !hideWeekdays}
                        <thead aria-hidden="true">
                            <tr class={['ui-calendar-weekdays', 'rdp-weekdays', cls.weekdays]}>
                                {#if showWeekNumber}
                                    <th aria-label={label.labelWeekNumberHeader()} class={['ui-calendar-week-number-header', 'rdp-week_number_header', cls.week_number_header]} scope="col">
                                        {format.formatWeekNumberHeader()}
                                    </th>
                                {/if}
                                {#each weekdays as weekday (weekday.getTime())}
                                    <th aria-label={label.labelWeekday(weekday)} class={['ui-calendar-weekday', 'rdp-weekday', cls.weekday]} scope="col">
                                        {format.formatWeekdayName(weekday)}
                                    </th>
                                {/each}
                            </tr>
                        </thead>
                    {/if}
                    <tbody class={['ui-calendar-weeks', 'rdp-weeks', cls.weeks]}>
                        {#each calendarMonth.weeks as week (week.days[0].isoDate)}
                            <tr class={['ui-calendar-week', 'rdp-week', cls.week]}>
                                {#if showWeekNumber}
                                    <!-- svelte-ignore a11y_misplaced_scope -->
                                    <td aria-label={label.labelWeekNumber(week.weekNumber)} class={['ui-calendar-week-number', 'rdp-week_number', cls.week_number]} scope="row" role="rowheader">
                                        <div class="ui-calendar-week-number-cell">{format.formatWeekNumber(week.weekNumber)}</div>
                                    </td>
                                {/if}
                                {#each week.days as day (day.isoDate)}
                                    {@const modifiers = calendar.getModifiers(day)}
                                    <td
                                        class={dayClasses(modifiers)}
                                        role="gridcell"
                                        aria-selected={modifiers.selected || undefined}
                                        aria-label={!isInteractive && !modifiers.hidden ? label.labelGridcell(day.date, modifiers) : undefined}
                                        data-day={day.isoDate}
                                        data-month={day.outside ? day.dateMonthId : undefined}
                                        data-selected={modifiers.selected || undefined}
                                        data-disabled={modifiers.disabled || undefined}
                                        data-hidden={modifiers.hidden || undefined}
                                        data-outside={day.outside || undefined}
                                        data-focused={modifiers.focused || undefined}
                                        data-today={modifiers.today || undefined}
                                    >
                                        {#if !modifiers.hidden && isInteractive}
                                            <DayButton
                                                {day}
                                                {modifiers}
                                                class={cls.day_button}
                                                type="button"
                                                disabled={(!modifiers.focused && modifiers.disabled) || undefined}
                                                aria-disabled={(modifiers.focused && modifiers.disabled) || undefined}
                                                tabindex={calendar.isFocusTarget(day) ? 0 : -1}
                                                aria-label={label.labelDayButton(day.date, modifiers)}
                                                onclick={(event: MouseEvent) => handleDayClick(day, modifiers, event)}
                                                onfocus={(event: FocusEvent) => {
                                                    calendar.setFocused(day);
                                                    onDayFocus?.(day.date, modifiers, event);
                                                }}
                                                onblur={(event: FocusEvent) => {
                                                    calendar.blur(day);
                                                    onDayBlur?.(day.date, modifiers, event);
                                                }}
                                                onkeydown={(event: KeyboardEvent) => handleDayKeyDown(day, modifiers, event)}
                                                onmouseenter={(event: MouseEvent) => onDayMouseEnter?.(day.date, modifiers, event)}
                                                onmouseleave={(event: MouseEvent) => onDayMouseLeave?.(day.date, modifiers, event)}
                                            >
                                                {format.formatDay(day.date)}
                                            </DayButton>
                                        {:else if !modifiers.hidden}
                                            {format.formatDay(day.date)}
                                        {/if}
                                    </td>
                                {/each}
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        {/each}
    </div>
    {#if footer}
        <div class={['ui-calendar-footer', 'rdp-footer', cls.footer]} role="status" aria-live="polite">{@render footer()}</div>
    {/if}
</div>
