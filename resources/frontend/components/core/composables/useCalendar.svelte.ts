/**
 * define import
 */
import type { DateLib } from '@/frontend/components/form/controls/calendar/dateLib';
import type {
    CalendarDay,
    CalendarMode,
    CalendarMonth,
    CalendarSelected,
    CaptionLayout,
    DateRange,
    DropdownOption,
    Matcher,
    Modifiers,
} from '@/frontend/components/form/controls/calendar/types';

import {
    addDays,
    addToRange,
    dateMatchModifiers,
    differenceInCalendarDays,
    isSameDay,
    rangeIncludesDate,
} from '@/frontend/components/form/controls/calendar/dateLib';

/**
 * define types
 */
export interface UseCalendarOptions {
    dateLib: DateLib;
    today: Date;
    mode?: CalendarMode;
    selected?: CalendarSelected;
    required?: boolean;
    min?: number;
    max?: number;
    excludeDisabled?: boolean;
    resetOnSelect?: boolean;
    month?: Date;
    defaultMonth?: Date;
    startMonth?: Date;
    endMonth?: Date;
    captionLayout?: CaptionLayout;
    numberOfMonths: number;
    fixedWeeks?: boolean;
    ISOWeek?: boolean;
    showOutsideDays?: boolean;
    reverseMonths?: boolean;
    pagedNavigation?: boolean;
    disableNavigation?: boolean;
    autoFocus?: boolean;
    disabled?: Matcher | Matcher[];
    hidden?: Matcher | Matcher[];
    modifiers?: Record<string, Matcher | Matcher[] | undefined>;
    /** called with the new selection; the caller stores it (bindable `selected`) */
    onSelect: (selected: CalendarSelected, triggerDate: Date, modifiers: Modifiers, event: Event) => void;
    /** called with the new first displayed month; the caller stores it when `month` is controlled */
    onMonthChange: (month: Date) => void;
}

export type MoveBy = 'day' | 'week' | 'month' | 'year' | 'startOfWeek' | 'endOfWeek';
export type MoveDir = 'before' | 'after';

/**
 * a CalendarDay for `date` shown in `displayMonth` (react-day-picker's CalendarDay class)
 */
function createDay(date: Date, displayMonth: Date, lib: DateLib): CalendarDay {
    return {
        date,
        displayMonth,
        outside: !lib.isSameMonth(date, displayMonth),
        isoDate: lib.isoDate(date),
        displayMonthId: lib.monthId(displayMonth),
        dateMonthId: lib.monthId(date),
    };
}

/**
 * same date shown in the same month (CalendarDay#isEqualTo)
 */
export function isSameCalendarDay(left: CalendarDay | undefined, right: CalendarDay, lib: DateLib): boolean {
    return Boolean(left && isSameDay(left.date, right.date) && lib.isSameMonth(left.displayMonth, right.displayMonth));
}

/**
 * The state machine behind react-day-picker's DayPicker: navigation range, displayed months and their weeks,
 * day modifiers, selection for the three modes, and the roving focus with keyboard moves. `options` is a getter
 * so every derived value follows the props.
 */
export function useCalendar(options: () => UseCalendarOptions) {
    /**
     * define variable
     *
     * Navigation bounds (getNavMonths): a year dropdown without bounds spans the last 100 years up to this one.
     */
    const lib = $derived(options().dateLib);

    const nav = $derived.by(() => {
        const { startMonth, endMonth, captionLayout, today } = options();
        const hasYearDropdown = captionLayout === 'dropdown' || captionLayout === 'dropdown-years';
        let start = startMonth ? lib.startOfMonth(startMonth) : undefined;
        let end = endMonth ? lib.endOfMonth(endMonth) : undefined;
        if (!start && hasYearDropdown) start = lib.startOfYear(lib.addYears(today, -100));
        if (!end && hasYearDropdown) end = lib.endOfYear(today);
        return { start, end };
    });

    let internalMonth = $state.raw(initialMonth(options().month ?? options().defaultMonth));

    const firstMonth = $derived(options().month ? initialMonth(options().month) : internalMonth);

    const months = $derived.by(() => buildMonths(firstMonth));
    const days = $derived(months.flatMap((month) => month.weeks.flatMap((week) => week.days)));

    const previousMonth = $derived.by(() => {
        const { disableNavigation, pagedNavigation, numberOfMonths } = options();
        if (disableNavigation) return undefined;
        const month = lib.startOfMonth(firstMonth);
        if (nav.start && lib.differenceInCalendarMonths(month, nav.start) <= 0) return undefined;
        return lib.addMonths(month, -(pagedNavigation ? numberOfMonths : 1));
    });

    const nextMonth = $derived.by(() => {
        const { disableNavigation, pagedNavigation, numberOfMonths } = options();
        if (disableNavigation) return undefined;
        const month = lib.startOfMonth(firstMonth);
        if (nav.end && lib.differenceInCalendarMonths(nav.end, firstMonth) < numberOfMonths) return undefined;
        return lib.addMonths(month, pagedNavigation ? numberOfMonths : 1);
    });

    /**
     * The flag lists of createGetModifiers, computed once per render; keyed by day object identity.
     */
    const flags = $derived.by(() => {
        const { disabled, hidden, modifiers, showOutsideDays, today } = options();
        const navStart = nav.start && lib.startOfMonth(nav.start);
        const navEnd = nav.end && lib.endOfMonth(nav.end);
        const map = new Map<CalendarDay, Modifiers>();
        for (const day of days) {
            const { date, outside } = day;
            const custom: Record<string, boolean> = {};
            for (const [name, matcher] of Object.entries(modifiers ?? {})) {
                if (matcher !== undefined && dateMatchModifiers(date, matcher)) custom[name] = true;
            }
            map.set(day, {
                focused: false,
                disabled: Boolean(disabled !== undefined && dateMatchModifiers(date, disabled)),
                hidden:
                    Boolean(hidden !== undefined && dateMatchModifiers(date, hidden)) ||
                    Boolean(navStart && differenceInCalendarDays(date, navStart) < 0) ||
                    Boolean(navEnd && differenceInCalendarDays(date, navEnd) > 0) ||
                    (!showOutsideDays && outside),
                outside,
                today: isSameDay(date, today),
                ...custom,
            });
        }
        return map;
    });

    let focused = $state.raw<CalendarDay | undefined>(undefined);
    let lastFocused = $state.raw<CalendarDay | undefined>(undefined);
    let autoFocused = false;

    /**
     * The roving tabindex target (calculateFocusTarget): last focused day, then a selected day, then today,
     * else the first focusable day; outside, disabled and hidden days never take it.
     */
    const focusTarget = $derived.by(() => {
        let target: CalendarDay | undefined;
        let priority = -1;
        for (const day of days) {
            const modifiers = flags.get(day);
            if (!modifiers || modifiers.disabled || modifiers.hidden || modifiers.outside) continue;
            if (modifiers.focused && priority < 3) {
                target = day;
                priority = 3;
            } else if (isSameCalendarDay(lastFocused, day, lib) && priority < 2) {
                target = day;
                priority = 2;
            } else if (isSelected(day.date) && priority < 1) {
                target = day;
                priority = 1;
            } else if (modifiers.today && priority < 0) {
                target = day;
                priority = 0;
            }
        }
        return (
            target ??
            days.find((day) => {
                const modifiers = flags.get(day);
                return modifiers && !modifiers.disabled && !modifiers.hidden && !modifiers.outside;
            })
        );
    });

    /**
     * the first displayed month (getInitialMonth): clamped so every displayed month stays inside the bounds
     */
    function initialMonth(month: Date | undefined): Date {
        const { today, numberOfMonths } = options();
        const { start, end } = nav;
        let initial = month ?? today;
        if (end && lib.differenceInCalendarMonths(end, initial) < numberOfMonths - 1)
            initial = lib.addMonths(end, -(numberOfMonths - 1));
        if (start && lib.differenceInCalendarMonths(initial, start) < 0) initial = start;
        return lib.startOfMonth(initial);
    }

    /**
     * the displayed months and their weeks (getDisplayMonths + getDates + getMonths)
     */
    function buildMonths(first: Date): CalendarMonth[] {
        const { numberOfMonths, fixedWeeks, ISOWeek, reverseMonths, endMonth } = options();
        const weekStartsOn = ISOWeek ? 1 : lib.weekStartsOn;
        const displayMonths: Date[] = [];
        for (let index = 0; index < numberOfMonths; index++) {
            const month = lib.addMonths(first, index);
            if (nav.end && month.getTime() > nav.end.getTime()) break;
            displayMonths.push(month);
        }
        const maxDate = endMonth ? lib.endOfWeek(lib.endOfMonth(endMonth), weekStartsOn) : undefined;
        const result = displayMonths.map((month) => {
            const firstDate = lib.startOfWeek(month, weekStartsOn);
            let lastDate = lib.endOfWeek(lib.endOfMonth(month), weekStartsOn);
            if (maxDate && lastDate.getTime() > maxDate.getTime()) lastDate = maxDate;
            let count = differenceInCalendarDays(lastDate, firstDate) + 1;
            if (fixedWeeks && count < 42) count = 42;
            const weeks = [];
            for (let offset = 0; offset < count; offset += 7) {
                const weekDays = Array.from({ length: Math.min(7, count - offset) }, (_, index) =>
                    createDay(addDays(firstDate, offset + index), month, lib),
                );
                weeks.push({ weekNumber: lib.getWeek(weekDays[0].date, ISOWeek), days: weekDays });
            }
            return { date: month, weeks };
        });
        return reverseMonths ? result.reverse() : result;
    }

    /**
     * is `date` part of the current selection
     */
    function isSelected(date: Date): boolean {
        const { mode, selected } = options();
        if (!selected) return false;
        if (mode === 'single') return selected instanceof Date && isSameDay(selected, date);
        if (mode === 'multiple') return Array.isArray(selected) && selected.some((item) => isSameDay(item, date));
        if (mode === 'range')
            return !(selected instanceof Date) && !Array.isArray(selected) && rangeIncludesDate(selected, date);
        return false;
    }

    /**
     * every modifier of a day, the selection states included (what DayPicker hands to Day and DayButton)
     */
    function getModifiers(day: CalendarDay): Modifiers {
        const { mode, selected } = options();
        const modifiers: Modifiers = {
            ...(flags.get(day) ?? {
                focused: false,
                disabled: false,
                hidden: false,
                outside: day.outside,
                today: false,
            }),
        };
        modifiers.focused = !modifiers.hidden && isSameCalendarDay(focused, day, lib);
        modifiers.selected = (mode ? isSelected(day.date) : false) || modifiers.selected || undefined;
        if (mode === 'range' && selected && !(selected instanceof Date) && !Array.isArray(selected)) {
            const { from, to } = selected;
            modifiers.range_start = Boolean(from && to && isSameDay(day.date, from));
            modifiers.range_end = Boolean(from && to && isSameDay(day.date, to));
            modifiers.range_middle = rangeIncludesDate(selected, day.date, true);
        }
        return modifiers;
    }

    /**
     * show the month of `date` first, clamped to the navigation bounds
     */
    function goToMonth(date: Date) {
        if (options().disableNavigation) return;
        let month = lib.startOfMonth(date);
        if (nav.start && month.getTime() < lib.startOfMonth(nav.start).getTime()) month = lib.startOfMonth(nav.start);
        if (nav.end && month.getTime() > lib.startOfMonth(nav.end).getTime()) month = lib.startOfMonth(nav.end);
        internalMonth = month;
        options().onMonthChange(month);
    }

    /**
     * apply a click on `date` to the selection of the current mode (useSingle / useMulti / useRange)
     */
    function select(date: Date, modifiers: Modifiers, event: Event) {
        const { mode, selected, required, min, max, excludeDisabled, resetOnSelect, disabled } = options();
        let next: CalendarSelected;
        if (mode === 'single') {
            next = !required && selected instanceof Date && isSameDay(date, selected) ? undefined : date;
        } else if (mode === 'multiple') {
            const list = Array.isArray(selected) ? selected : [];
            if (isSelected(date)) {
                if (list.length === min || (required && list.length === 1)) return;
                next = list.filter((item) => !isSameDay(item, date));
            } else {
                next = list.length === max ? [date] : [...list, date];
            }
        } else if (mode === 'range') {
            const range = selected && !(selected instanceof Date) && !Array.isArray(selected) ? selected : undefined;
            const hasFullRange = Boolean(range?.from && range.to);
            if (resetOnSelect && (hasFullRange || !range?.from)) {
                const singleDay = Boolean(
                    range?.from && range.to && isSameDay(range.from, range.to) && isSameDay(date, range.from),
                );
                next = !required && singleDay ? undefined : { from: date, to: undefined };
            } else {
                next = addToRange(date, range, min, max, required);
            }
            const result = next as DateRange | undefined;
            if (excludeDisabled && disabled !== undefined && result?.from && result.to) {
                for (
                    let cursor = result.from;
                    differenceInCalendarDays(result.to, cursor) >= 0;
                    cursor = addDays(cursor, 1)
                ) {
                    if (dateMatchModifiers(cursor, disabled)) {
                        next = { from: date, to: undefined };
                        break;
                    }
                }
            }
        } else {
            return;
        }
        options().onSelect(next, date, modifiers, event);
    }

    /**
     * the date a keyboard move lands on (getFocusableDate), kept inside the navigation bounds
     */
    function focusableDate(moveBy: MoveBy, moveDir: MoveDir, date: Date): Date {
        const { ISOWeek } = options();
        const weekStartsOn = ISOWeek ? 1 : lib.weekStartsOn;
        const step = moveDir === 'after' ? 1 : -1;
        const moves: Record<MoveBy, () => Date> = {
            day: () => addDays(date, step),
            week: () => lib.addWeeks(date, step),
            month: () => lib.addMonths(date, step),
            year: () => lib.addYears(date, step),
            startOfWeek: () => lib.startOfWeek(date, weekStartsOn),
            endOfWeek: () => lib.endOfWeek(date, weekStartsOn),
        };
        const next = moves[moveBy]();
        if (moveDir === 'before' && nav.start && next.getTime() < nav.start.getTime()) return nav.start;
        if (moveDir === 'after' && nav.end && next.getTime() > nav.end.getTime()) return nav.end;
        return next;
    }

    /**
     * move the focus by a keyboard step, skipping disabled and hidden days (getNextFocus + useFocus#moveFocus)
     */
    function moveFocus(moveBy: MoveBy, moveDir: MoveDir) {
        if (!focused) return;
        const { disabled, hidden, disableNavigation } = options();
        let reference = focused.date;
        let next: CalendarDay | undefined;
        for (let attempt = 0; attempt <= 365; attempt++) {
            const date = focusableDate(moveBy, moveDir, reference);
            const blocked =
                (disabled !== undefined && dateMatchModifiers(date, disabled)) ||
                (hidden !== undefined && dateMatchModifiers(date, hidden));
            if (!blocked) {
                next = createDay(date, date, lib);
                break;
            }
            reference = date;
        }
        if (!next) return;
        const target = next;
        const inCalendar = days.some((day) => isSameCalendarDay(target, day, lib));
        if (disableNavigation && !inCalendar) return;
        if (!inCalendar) goToMonth(target.date);
        focused = target;
    }

    /**
     * a day button loses focus: the focused day becomes the roving target, and the focus state clears when it
     * was this day. A blur from a day that is no longer displayed (its button removed by a keyboard move into
     * another month) is ignored, as React never delivers it.
     */
    function blur(day: CalendarDay) {
        if (!days.some((item) => isSameCalendarDay(day, item, lib))) return;
        lastFocused = focused;
        if (isSameCalendarDay(focused, day, lib)) focused = undefined;
    }

    /**
     * mark a day as focused (its button then takes the DOM focus)
     */
    function setFocused(day: CalendarDay | undefined) {
        focused = day;
    }

    /**
     * month options of the month dropdown (getMonthOptions)
     */
    function monthOptions(month: Date, format: (month: Date) => string): DropdownOption[] {
        const start = lib.startOfYear(month);
        return Array.from({ length: 12 }, (_, index) => {
            const date = lib.addMonths(start, index);
            const disabled = Boolean(
                (nav.start && date.getTime() < lib.startOfMonth(nav.start).getTime()) ||
                (nav.end && date.getTime() > lib.startOfMonth(nav.end).getTime()),
            );
            return { value: lib.getMonth(date), label: format(date), disabled };
        });
    }

    /**
     * year options of the year dropdown (getYearOptions)
     */
    function yearOptions(format: (year: Date) => string, reverse = false): DropdownOption[] {
        if (!nav.start || !nav.end) return [];
        const first = lib.getYear(nav.start);
        const last = lib.getYear(nav.end);
        const result: DropdownOption[] = [];
        for (let year = first; year <= last; year++) {
            const date = lib.setYear(lib.startOfYear(nav.start), year);
            result.push({ value: year, label: format(date), disabled: false });
        }
        return reverse ? result.reverse() : result;
    }

    /**
     * with `autoFocus`, the focus target takes the focus once on mount
     */
    function applyAutoFocus() {
        if (autoFocused || !options().autoFocus) return;
        autoFocused = true;
        focused = focusTarget;
    }

    applyAutoFocus();

    return {
        get months() {
            return months;
        },
        get previousMonth() {
            return previousMonth;
        },
        get nextMonth() {
            return nextMonth;
        },
        get focused() {
            return focused;
        },
        isFocusTarget: (day: CalendarDay) => isSameCalendarDay(focusTarget, day, lib),
        getModifiers,
        goToMonth,
        select,
        moveFocus,
        blur,
        setFocused,
        monthOptions,
        yearOptions,
    };
}
