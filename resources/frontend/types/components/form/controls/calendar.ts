/**
 * define import
 */
import type { Component } from 'svelte';
import type { HTMLButtonAttributes } from 'svelte/elements';

/**
 * define types
 *
 * The subset of react-day-picker v9's public types the shadcn Calendar uses, with the same names and shapes.
 */
export type CalendarMode = 'single' | 'multiple' | 'range';

export type CaptionLayout = 'label' | 'dropdown' | 'dropdown-months' | 'dropdown-years';

export interface DateRange {
    from: Date | undefined;
    to?: Date | undefined;
}

export interface DateBefore {
    before: Date;
}

export interface DateAfter {
    after: Date;
}

export interface DateInterval {
    before: Date;
    after: Date;
}

export interface DayOfWeek {
    dayOfWeek: number | number[];
}

/** a rule matching days: react-day-picker's `Matcher` */
export type Matcher =
    | boolean
    | ((date: Date) => boolean)
    | Date
    | Date[]
    | DateRange
    | DateBefore
    | DateAfter
    | DateInterval
    | DayOfWeek;

/** the value of `selected` for each mode: a date, a list of dates, or a range */
export type CalendarSelected = Date | Date[] | DateRange | undefined;

/** the day flags and selection states of a day, plus the consumer's own `modifiers` */
export interface Modifiers {
    focused: boolean;
    disabled: boolean;
    hidden: boolean;
    outside: boolean;
    today: boolean;
    selected?: boolean;
    range_start?: boolean;
    range_middle?: boolean;
    range_end?: boolean;
    [name: string]: boolean | undefined;
}

/** a day cell; the same date shows in two months when outside days are visible, `displayMonth` tells them apart */
export interface CalendarDay {
    date: Date;
    displayMonth: Date;
    outside: boolean;
    isoDate: string;
    displayMonthId: string;
    dateMonthId: string;
}

export interface CalendarWeek {
    weekNumber: number;
    days: CalendarDay[];
}

export interface CalendarMonth {
    date: Date;
    weeks: CalendarWeek[];
}

export interface DropdownOption {
    value: number;
    label: string;
    disabled: boolean;
}

/** react-day-picker's DateLib options, resolved from the Calendar props */
export interface DateLibOptions {
    /** BCP 47 locale for names and labels (default `en-US`, never the machine's locale) */
    locale?: string;
    /** Intl calendar system: `gregory` (default), `persian`, `islamic-umalqura`, ... (12-month calendars) */
    calendar?: string;
    /** Intl numbering system for digits (default `latn`) */
    numerals?: string;
    /** first day of the week, 0 = Sunday (default: the locale's, Sunday for en-US) */
    weekStartsOn?: number;
    /** the day of January that the first week must contain (default 1) */
    firstWeekContainsDate?: number;
    /** time zone used for "today" (default: the machine's) */
    timeZone?: string;
}

export interface Formatters {
    formatCaption: (month: Date) => string;
    formatDay: (date: Date) => string;
    formatMonthDropdown: (month: Date) => string;
    formatYearDropdown: (year: Date) => string;
    formatWeekdayName: (weekday: Date) => string;
    formatWeekNumber: (weekNumber: number) => string;
    formatWeekNumberHeader: () => string;
}

export interface Labels {
    labelDayButton: (date: Date, modifiers: Modifiers) => string;
    labelGridcell: (date: Date, modifiers: Modifiers) => string;
    labelGrid: (month: Date) => string;
    labelMonthDropdown: () => string;
    labelYearDropdown: () => string;
    labelNav: () => string;
    labelPrevious: (month: Date | undefined) => string;
    labelNext: (month: Date | undefined) => string;
    labelWeekday: (weekday: Date) => string;
    labelWeekNumber: (weekNumber: number) => string;
    labelWeekNumberHeader: () => string;
}

/** react-day-picker's `classNames` keys: extra classes for each part, appended after the shadcn ones */
export type CalendarClassNames = Partial<
    Record<
        | 'root'
        | 'months'
        | 'month'
        | 'nav'
        | 'button_previous'
        | 'button_next'
        | 'chevron'
        | 'month_caption'
        | 'caption_label'
        | 'dropdowns'
        | 'dropdown_root'
        | 'dropdown'
        | 'months_dropdown'
        | 'years_dropdown'
        | 'month_grid'
        | 'weekdays'
        | 'weekday'
        | 'weeks'
        | 'week'
        | 'week_number_header'
        | 'week_number'
        | 'day'
        | 'day_button'
        | 'footer'
        | 'selected'
        | 'range_start'
        | 'range_middle'
        | 'range_end'
        | 'today'
        | 'outside'
        | 'disabled'
        | 'hidden'
        | 'focused',
        string
    >
>;

/** the props a day button receives, like react-day-picker's DayButton component */
export interface CalendarDayButtonProps extends HTMLButtonAttributes {
    day: CalendarDay;
    modifiers: Modifiers;
    ref?: HTMLButtonElement | null;
}

/** replaceable parts, like react-day-picker's `components` prop */
export interface CalendarComponents {
    DayButton?: Component<CalendarDayButtonProps>;
}
