/**
 * define import
 */
import type { DateLibOptions, DateRange, Matcher } from '@/frontend/types/components/form/controls/calendar';

/**
 * define types
 *
 * A day in the active calendar system; `month` is 0-based like Date#getMonth.
 */
interface Ymd {
    year: number;
    month: number;
    day: number;
}

/**
 * define variable
 *
 * Locales whose month/year caption puts the year first (react-day-picker's DateLib.yearFirstLocales).
 */
const yearFirstLocales = new Set([
    'eu',
    'hu',
    'ja',
    'ja-Hira',
    'ja-JP',
    'ko',
    'ko-KR',
    'lt',
    'lt-LT',
    'lv',
    'lv-LV',
    'mn',
    'mn-MN',
    'zh',
    'zh-CN',
    'zh-HK',
    'zh-TW',
]);

/** average month length of a calendar, to land near a far-away month before stepping onto it */
const averageMonthDays: Record<string, number> = {
    islamic: 29.53,
    'islamic-civil': 29.53,
    'islamic-tbla': 29.53,
    'islamic-umalqura': 29.53,
    'islamic-rgsa': 29.53,
};

/**
 * midnight of the same calendar day (local time)
 */
export function startOfDay(date: Date): Date {
    const result = new Date(date);
    result.setHours(0, 0, 0, 0);
    return result;
}

/**
 * add days, keeping the time of day (date-fns addDays)
 */
export function addDays(date: Date, amount: number): Date {
    const result = new Date(date);
    result.setDate(result.getDate() + amount);
    return result;
}

/**
 * whole calendar days from `right` to `left`, immune to DST shifts
 */
export function differenceInCalendarDays(left: Date, right: Date): number {
    const a = Date.UTC(left.getFullYear(), left.getMonth(), left.getDate());
    const b = Date.UTC(right.getFullYear(), right.getMonth(), right.getDate());
    return Math.round((a - b) / 86_400_000);
}

/**
 * true when both dates fall on the same calendar day
 */
export function isSameDay(left: Date, right: Date): boolean {
    return (
        left.getFullYear() === right.getFullYear() &&
        left.getMonth() === right.getMonth() &&
        left.getDate() === right.getDate()
    );
}

/**
 * true for a valid Date instance
 */
export function isDate(value: unknown): value is Date {
    return value instanceof Date && !Number.isNaN(value.getTime());
}

/**
 * react-day-picker's rangeIncludesDate: is `date` inside the range (optionally without its ends)
 */
export function rangeIncludesDate(range: DateRange, date: Date, excludeEnds = false): boolean {
    let { from, to } = range;
    if (from && to) {
        if (differenceInCalendarDays(to, from) < 0) [from, to] = [to, from];
        const edge = excludeEnds ? 1 : 0;
        return differenceInCalendarDays(date, from) >= edge && differenceInCalendarDays(to, date) >= edge;
    }
    if (!excludeEnds && to) return isSameDay(to, date);
    if (!excludeEnds && from) return isSameDay(from, date);
    return false;
}

/**
 * react-day-picker's dateMatchModifiers: does `date` match any of the matchers
 */
export function dateMatchModifiers(date: Date, matchers: Matcher | Matcher[]): boolean {
    const list = Array.isArray(matchers) ? matchers : [matchers];
    return list.some((matcher) => {
        if (typeof matcher === 'boolean') return matcher;
        if (typeof matcher === 'function') return matcher(date);
        if (isDate(matcher)) return isSameDay(date, matcher);
        if (Array.isArray(matcher)) return matcher.some((item) => isSameDay(date, item));
        if (!matcher || typeof matcher !== 'object') return false;
        if ('from' in matcher) return rangeIncludesDate(matcher, date);
        if ('dayOfWeek' in matcher) {
            return Array.isArray(matcher.dayOfWeek)
                ? matcher.dayOfWeek.includes(date.getDay())
                : matcher.dayOfWeek === date.getDay();
        }
        if ('before' in matcher && 'after' in matcher) {
            const isDayBefore = differenceInCalendarDays(matcher.before, date) > 0;
            const isDayAfter = differenceInCalendarDays(matcher.after, date) < 0;
            return matcher.before.getTime() > matcher.after.getTime()
                ? isDayAfter && isDayBefore
                : isDayBefore || isDayAfter;
        }
        if ('after' in matcher) return differenceInCalendarDays(date, matcher.after) > 0;
        if ('before' in matcher) return differenceInCalendarDays(matcher.before, date) > 0;
        return false;
    });
}

/**
 * react-day-picker's addToRange: the range after clicking `date`
 */
export function addToRange(
    date: Date,
    initial: DateRange | undefined,
    min = 0,
    max = 0,
    required = false,
): DateRange | undefined {
    const { from, to } = initial ?? {};
    let range: DateRange | undefined;
    if (!from && !to) {
        range = { from: date, to: min > 0 ? undefined : date };
    } else if (from && !to) {
        if (isSameDay(from, date)) {
            if (min === 0) range = { from, to: date };
            else if (required) range = { from, to: undefined };
            else range = undefined;
        } else if (date.getTime() < from.getTime()) {
            range = { from: date, to: from };
        } else {
            range = { from, to: date };
        }
    } else if (from && to) {
        if (isSameDay(from, date) && isSameDay(to, date)) {
            range = required ? { from, to } : undefined;
        } else if (isSameDay(from, date)) {
            range = { from, to: min > 0 ? undefined : date };
        } else if (isSameDay(to, date)) {
            range = { from: date, to: min > 0 ? undefined : date };
        } else if (date.getTime() < from.getTime()) {
            range = { from: date, to };
        } else {
            range = { from, to: date };
        }
    }
    if (range?.from && range.to) {
        const diff = differenceInCalendarDays(range.to, range.from);
        if ((max > 0 && diff > max) || (min > 1 && diff < min)) range = { from: date, to: undefined };
    }
    return range;
}

/**
 * English ordinal suffix, as date-fns' `do` token prints it (1st, 2nd, 3rd, 11th)
 */
function ordinal(value: number): string {
    const rem100 = value % 100;
    if (rem100 > 10 && rem100 < 20) return `${value}th`;
    return `${value}${['th', 'st', 'nd', 'rd'][value % 10] ?? 'th'}`;
}

/**
 * zero-pad a number to `length` digits
 */
function pad(value: number, length: number): string {
    return String(Math.abs(value)).padStart(length, '0');
}

/**
 * Date math and formatting for one locale and calendar system, built on native Date and Intl only. It plays the
 * part of react-day-picker's DateLib (date-fns): week math is calendar-independent, month and year math follows
 * the chosen Intl calendar. Dates are local calendar days; the machine's time zone never shifts a day.
 */
export class DateLib {
    readonly locale: string;
    readonly calendar: string;
    readonly numerals: string;
    readonly weekStartsOn: number;
    readonly firstWeekContainsDate: number;
    readonly timeZone: string | undefined;
    /** the month/year caption and dropdowns put the year first */
    readonly yearFirst: boolean;

    #gregorian: boolean;
    #english: boolean;
    #formats = new Map<string, Intl.DateTimeFormat>();
    #parts: Intl.DateTimeFormat;
    #ymd = new Map<number, Ymd>();
    #digits: string[];

    constructor(options: DateLibOptions = {}) {
        this.locale = options.locale ?? 'en-US';
        this.calendar = options.calendar ?? 'gregory';
        this.numerals = options.numerals ?? 'latn';
        this.weekStartsOn = options.weekStartsOn ?? DateLib.localeWeekStart(this.locale);
        this.firstWeekContainsDate = options.firstWeekContainsDate ?? 1;
        this.timeZone = options.timeZone;
        this.yearFirst = yearFirstLocales.has(this.locale);
        this.#gregorian = this.calendar === 'gregory' || this.calendar === 'iso8601';
        this.#english = this.locale.toLowerCase().startsWith('en');
        const numbers = new Intl.NumberFormat(`en-u-nu-${this.numerals}`, { useGrouping: false });
        this.#digits = Array.from({ length: 10 }, (_, index) => numbers.format(index));
        const partsLocale = new Intl.Locale('en-US', { calendar: this.calendar, numberingSystem: 'latn' }).toString();
        this.#parts = new Intl.DateTimeFormat(partsLocale, { year: 'numeric', month: 'numeric', day: 'numeric' });
    }

    /**
     * the locale's first day of the week (Intl week info), Sunday when the engine doesn't know it
     */
    static localeWeekStart(locale: string): number {
        try {
            const info = new Intl.Locale(locale) as Intl.Locale & {
                getWeekInfo?: () => { firstDay: number };
                weekInfo?: { firstDay: number };
            };
            const firstDay = (info.getWeekInfo?.() ?? info.weekInfo)?.firstDay;
            return firstDay === undefined ? 0 : firstDay % 7;
        } catch {
            return 0;
        }
    }

    /**
     * today's date, read in `timeZone` when one is set
     */
    today(): Date {
        const now = new Date();
        if (!this.timeZone) return now;
        const parts = new Intl.DateTimeFormat('en-US', {
            timeZone: this.timeZone,
            year: 'numeric',
            month: 'numeric',
            day: 'numeric',
            hour: 'numeric',
            minute: 'numeric',
            second: 'numeric',
            hourCycle: 'h23',
        }).formatToParts(now);
        const get = (type: string) => Number(parts.find((part) => part.type === type)?.value ?? 0);
        const result = new Date(get('year'), get('month') - 1, get('day'), get('hour'), get('minute'), get('second'));
        result.setFullYear(get('year'));
        return result;
    }

    /**
     * a cached Intl formatter for this locale, calendar and numbering system
     */
    intl(options: Intl.DateTimeFormatOptions): Intl.DateTimeFormat {
        const key = JSON.stringify(options);
        let format = this.#formats.get(key);
        if (!format) {
            const locale = new Intl.Locale(this.locale, {
                calendar: this.calendar,
                numberingSystem: this.numerals,
            }).toString();
            format = new Intl.DateTimeFormat(locale, options);
            this.#formats.set(key, format);
        }
        return format;
    }

    /**
     * year, month and day of `date` in the active calendar system
     */
    ymd(date: Date): Ymd {
        if (this.#gregorian) return { year: date.getFullYear(), month: date.getMonth(), day: date.getDate() };
        const key = date.getFullYear() * 10_000 + date.getMonth() * 100 + date.getDate();
        let ymd = this.#ymd.get(key);
        if (!ymd) {
            const parts = this.#parts.formatToParts(startOfDay(date));
            const get = (type: string) => Number(parts.find((part) => part.type === type)?.value ?? 0);
            ymd = { year: get('year'), month: get('month') - 1, day: get('day') };
            this.#ymd.set(key, ymd);
        }
        return ymd;
    }

    /**
     * month index across years, so month distances are plain subtraction
     */
    #index(date: Date): number {
        const { year, month } = this.ymd(date);
        return year * 12 + month;
    }

    /**
     * first day of the month with the given index, found by jumping near it and stepping one month at a time
     */
    #monthStart(index: number, near: Date): Date {
        if (this.#gregorian) {
            const result = new Date(2000, 0, 1);
            result.setFullYear(Math.floor(index / 12), ((index % 12) + 12) % 12, 1);
            return result;
        }
        const average = averageMonthDays[this.calendar] ?? 30.44;
        let probe = addDays(this.startOfMonth(near), Math.round((index - this.#index(near)) * average) + 14);
        for (let current = this.#index(probe); current !== index; current = this.#index(probe)) {
            probe = current < index ? addDays(this.startOfMonth(probe), 32) : addDays(this.startOfMonth(probe), -1);
        }
        return this.startOfMonth(probe);
    }

    /**
     * a date from year, month (0-based) and day in the active calendar
     */
    newDate(year: number, month: number, day: number): Date {
        const start = this.#monthStart(year * 12 + month, new Date());
        return addDays(start, day - 1);
    }

    /**
     * shared month arithmetic that keeps the day (clamped) and the time of day, like date-fns addMonths
     */
    addMonths(date: Date, amount: number): Date {
        if (!amount) return new Date(date);
        const { day } = this.ymd(date);
        const start = this.#monthStart(this.#index(date) + amount, date);
        const result = addDays(start, Math.min(day, this.daysInMonth(start)) - 1);
        result.setHours(date.getHours(), date.getMinutes(), date.getSeconds(), date.getMilliseconds());
        return result;
    }

    /**
     * add whole years (12 months in every supported calendar)
     */
    addYears(date: Date, amount: number): Date {
        return this.addMonths(date, amount * 12);
    }

    /**
     * add whole weeks
     */
    addWeeks(date: Date, amount: number): Date {
        return addDays(date, amount * 7);
    }

    /**
     * midnight of the first day of the month
     */
    startOfMonth(date: Date): Date {
        return addDays(startOfDay(date), 1 - this.ymd(date).day);
    }

    /**
     * midnight of the last day of the month
     */
    endOfMonth(date: Date): Date {
        return addDays(this.#monthStart(this.#index(date) + 1, date), -1);
    }

    /**
     * number of days of the month `date` falls in
     */
    daysInMonth(date: Date): number {
        return this.ymd(this.endOfMonth(date)).day;
    }

    /**
     * midnight of the first day of the year
     */
    startOfYear(date: Date): Date {
        return this.#monthStart(this.ymd(date).year * 12, date);
    }

    /**
     * midnight of the last day of the year
     */
    endOfYear(date: Date): Date {
        return addDays(this.#monthStart((this.ymd(date).year + 1) * 12, date), -1);
    }

    /**
     * first day of the week, by `weekStartsOn` (or Monday for ISO weeks)
     */
    startOfWeek(date: Date, weekStartsOn = this.weekStartsOn): Date {
        const day = startOfDay(date);
        return addDays(day, -((day.getDay() - weekStartsOn + 7) % 7));
    }

    /**
     * last day of the week
     */
    endOfWeek(date: Date, weekStartsOn = this.weekStartsOn): Date {
        return addDays(this.startOfWeek(date, weekStartsOn), 6);
    }

    /**
     * 0-based month in the active calendar
     */
    getMonth(date: Date): number {
        return this.ymd(date).month;
    }

    /**
     * year in the active calendar
     */
    getYear(date: Date): number {
        return this.ymd(date).year;
    }

    /**
     * same day of a different month of the same year
     */
    setMonth(date: Date, month: number): Date {
        return this.addMonths(date, month - this.getMonth(date));
    }

    /**
     * same month and day of a different year
     */
    setYear(date: Date, year: number): Date {
        return this.addMonths(date, (year - this.getYear(date)) * 12);
    }

    /**
     * true when both dates are in the same month of the same year
     */
    isSameMonth(left: Date, right: Date): boolean {
        return this.#index(left) === this.#index(right);
    }

    /**
     * calendar months from `right` to `left`
     */
    differenceInCalendarMonths(left: Date, right: Date): number {
        return this.#index(left) - this.#index(right);
    }

    /**
     * week number: locale weeks (date-fns getWeek) or ISO weeks
     */
    getWeek(date: Date, iso = false): number {
        const weekStartsOn = iso ? 1 : this.weekStartsOn;
        const firstWeekContainsDate = iso ? 4 : this.firstWeekContainsDate;
        const weekYearStart = (year: number) =>
            this.startOfWeek(this.newDate(year, 0, firstWeekContainsDate), weekStartsOn);
        const year = this.getYear(date);
        let start = weekYearStart(year + 1);
        if (date.getTime() < start.getTime()) {
            start = weekYearStart(year);
            if (date.getTime() < start.getTime()) start = weekYearStart(year - 1);
        }
        return Math.floor(differenceInCalendarDays(this.startOfWeek(date, weekStartsOn), start) / 7) + 1;
    }

    /**
     * latin digits replaced by the numbering system's digits
     */
    formatNumber(value: number | string): string {
        return String(value).replace(/\d/g, (digit) => this.#digits[Number(digit)]);
    }

    /**
     * `yyyy-MM-dd` in the active calendar and numbering system (react-day-picker's day.isoDate)
     */
    isoDate(date: Date): string {
        const { year, month, day } = this.ymd(date);
        return this.formatNumber(`${pad(year, 4)}-${pad(month + 1, 2)}-${pad(day, 2)}`);
    }

    /**
     * `yyyy-MM` in the active calendar and numbering system
     */
    monthId(date: Date): string {
        const { year, month } = this.ymd(date);
        return this.formatNumber(`${pad(year, 4)}-${pad(month + 1, 2)}`);
    }

    /**
     * month name: `long` (LLLL) or `short` (LLL)
     */
    monthName(date: Date, width: 'long' | 'short' = 'long'): string {
        return this.intl({ month: width }).format(date);
    }

    /**
     * weekday name: `long` (cccc), `short` (ccc) or `narrow` (ccccc)
     */
    weekdayName(date: Date, width: 'long' | 'short' | 'narrow' = 'long'): string {
        return this.intl({ weekday: width }).format(date);
    }

    /**
     * two-letter weekday (date-fns `cccccc`): "Su", "Mo" in English, the short Intl name otherwise
     */
    weekdayShort(date: Date): string {
        const name = this.weekdayName(date, 'short');
        return this.#english ? name.slice(0, 2) : name;
    }

    /**
     * the year as `yyyy` in the numbering system
     */
    formatYear(date: Date): string {
        return this.formatNumber(pad(this.getYear(date), 4));
    }

    /**
     * month and year caption ("December 2026"), year first for the locales that write it that way
     */
    formatMonthYear(date: Date): string {
        if (this.yearFirst) return this.intl({ year: 'numeric', month: 'long' }).format(date);
        return `${this.monthName(date)} ${this.formatNumber(this.getYear(date))}`;
    }

    /**
     * a subset of date-fns `format` tokens, enough for the shadcn sources:
     * y yy yyyy, M MM MMM MMMM, L LL LLL LLLL, d dd do, E EEE EEEE EEEEEE, c ccc cccc cccccc, P PP PPP PPPP, 'text'
     */
    format(date: Date, pattern: string): string {
        const { year, month, day } = this.ymd(date);
        return pattern.replace(
            /'([^']*)'|([a-zA-Z])\2*(o?)/g,
            (token, literal: string | undefined, letter: string, suffix: string) => {
                if (literal !== undefined) return literal || "'";
                const length = token.length - suffix.length;
                switch (letter) {
                    case 'y':
                        return this.formatNumber(length === 2 ? pad(year % 100, 2) : pad(year, length));
                    case 'M':
                    case 'L':
                        if (length >= 4) return this.monthName(date);
                        if (length === 3) return this.monthName(date, 'short');
                        return this.formatNumber(pad(month + 1, length));
                    case 'd':
                        if (suffix) return this.#english ? ordinal(day) : this.formatNumber(day);
                        return this.formatNumber(pad(day, length));
                    case 'E':
                    case 'c':
                        if (length === 6) return this.weekdayShort(date);
                        if (length === 5) return this.weekdayName(date, 'narrow');
                        return this.weekdayName(date, length === 4 ? 'long' : 'short');
                    case 'P':
                        if (!this.#english)
                            return this.intl({
                                dateStyle: (['short', 'medium', 'long', 'full'] as const)[Math.min(length, 4) - 1],
                            }).format(date);
                        return this.format(
                            date,
                            ['MM/dd/yyyy', 'MMM d, y', 'MMMM do, y', 'EEEE, MMMM do, y'][Math.min(length, 4) - 1],
                        );
                    default:
                        return token;
                }
            },
        );
    }
}
