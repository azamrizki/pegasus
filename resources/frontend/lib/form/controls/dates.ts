/**
 * The text side of the date pickers (DatePicker, DateRangePicker): the values travel as `Y-m-d` / `Y-m-d H:i:s`
 * strings, the field shows `DD/MM/YYYY` (with ` HH:mm` when it has a time), and typed or pasted text is read in the
 * forms people copy around: `13/12/2026`, `13-12-2026`, `13.12.2026`, `2026-12-13`, `13 Des 2026`,
 * `13 December 2026`, `Dec 13, 2026`, each with an optional `14:30` after it. A range is two of them split by ` - `,
 * `–`, `—`, `~`, `s/d`, `to`, `sampai` or `hingga`.
 */

/**
 * define types
 */
export interface DateTimeParts {
    date: Date;
    /** `HH:mm`, or null when the text had no time */
    time: string | null;
}

export interface DateRangeParts {
    start: DateTimeParts;
    end: DateTimeParts;
}

export type DatePresetKey = 'today' | 'yesterday' | 'last7' | 'last30' | 'thisMonth' | 'lastMonth';

export interface DatePreset {
    key: DatePresetKey;
    from: Date;
    to: Date;
}

/**
 * define constants
 */
export const DATE_PRESETS: DatePresetKey[] = ['today', 'yesterday', 'last7', 'last30', 'thisMonth', 'lastMonth'];

const DAY = 86_400_000;
const RANGE_SEPARATOR = /\s+(?:-|s\/d|sd|to|until|sampai|hingga)\s+|\s*[–—~]\s*/i;
const TIME_TAIL = /^(.*?)(?:(?:\s+|\s*,\s*|T)(\d{1,2})[:.](\d{2})(?::\d{2})?)?$/i;
const YMD = /^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})$/;
const DMY = /^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4}|\d{2})$/;
const D_MONTH_Y = /^(\d{1,2})[\s-]*([\p{L}.]+)[\s-]*,?\s*(\d{4})$/u;
const MONTH_D_Y = /^([\p{L}.]+)\s+(\d{1,2}),?\s+(\d{4})$/u;

const monthCache = new Map<string, Map<string, number>>();

/**
 * a number as two digits
 */
export function pad(part: number): string {
    return String(part).padStart(2, '0');
}

/**
 * a local date as `Y-m-d`
 */
export function toIsoDate(date: Date): string {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/**
 * a `Y-m-d` (or `Y-m-d H:i[:s]`) string as its local day and `HH:mm` time, or null
 */
export function parseIsoValue(input: unknown): DateTimeParts | null {
    const match = typeof input === 'string' ? /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/.exec(input) : null;
    if (!match) return null;
    const date = makeDate(Number(match[1]), Number(match[2]), Number(match[3]));
    if (!date) return null;
    return { date, time: match[4] !== undefined ? makeTime(Number(match[4]), Number(match[5])) : null };
}

/**
 * the value string of a day (and a time, which also writes `:00` seconds)
 */
export function toIsoValue(date: Date, time?: string | null): string {
    return time ? `${toIsoDate(date)} ${time}:00` : toIsoDate(date);
}

/**
 * a day as the field shows it: `DD/MM/YYYY`, with ` HH:mm` after it when a time is given
 */
export function formatDateText(date: Date, time?: string | null): string {
    const text = `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()}`;
    return time ? `${text} ${time}` : text;
}

/**
 * the format the field asks for, for placeholders and the invalid message
 */
export function dateTextFormat(time = false): string {
    return time ? 'DD/MM/YYYY HH:mm' : 'DD/MM/YYYY';
}

/**
 * one typed or pasted date (with an optional time), or null when the text is not one
 */
export function parseDateText(text: string, locale?: string): DateTimeParts | null {
    const clean = text.trim().replace(/\s+/g, ' ');
    if (!clean) return null;
    const parts = TIME_TAIL.exec(clean);
    if (!parts) return null;
    const date = parseDay(parts[1].trim(), locale);
    if (!date) return null;
    if (parts[2] === undefined) return { date, time: null };
    const time = makeTime(Number(parts[2]), Number(parts[3]));
    return time ? { date, time } : null;
}

/**
 * a typed or pasted range, or one date read as a one-day range; the two ends come back in order
 */
export function parseRangeText(text: string, locale?: string): DateRangeParts | null {
    const clean = text.trim().replace(/\s+/g, ' ');
    if (!clean) return null;
    const pieces = clean.split(RANGE_SEPARATOR);
    if (pieces.length === 2) return orderRange(parseDateText(pieces[0], locale), parseDateText(pieces[1], locale));
    if (pieces.length > 2) return null;

    const single = parseDateText(clean, locale);
    if (single) return { start: single, end: single };

    // two days joined by a bare hyphen (`01/12/2026-13/12/2026`): try each hyphen as the split
    for (let index = clean.indexOf('-'); index > 0; index = clean.indexOf('-', index + 1)) {
        const range = orderRange(
            parseDateText(clean.slice(0, index), locale),
            parseDateText(clean.slice(index + 1), locale),
        );
        if (range) return range;
    }
    return null;
}

/**
 * the wall-clock time now in a timezone (the display timezone the backend formats dates in, shared as `timezone`),
 * as a local Date carrying that day and time; the browser's own time when the zone is missing or unknown
 */
export function nowIn(timeZone?: string): Date {
    const now = new Date();
    if (!timeZone) return now;
    try {
        const parts = new Intl.DateTimeFormat('en-US', {
            timeZone,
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
    } catch {
        return now;
    }
}

/**
 * a moment sent with its offset (ISO-8601, such as a broadcast `created_at`) as `YYYY-MM-DD HH:mm:ss` in a timezone
 * (the display timezone shared as `timezone`), the way the backend formats dates for pages; the browser's own zone
 * when the zone is missing or unknown, and the text as it came when it is not a date
 */
export function formatInTimezone(value: string, timeZone?: string): string {
    const moment = new Date(value);
    if (Number.isNaN(moment.getTime())) return value;
    const options: Intl.DateTimeFormatOptions = {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23',
    };
    let formatter: Intl.DateTimeFormat;
    try {
        formatter = new Intl.DateTimeFormat('en-US', { ...options, timeZone });
    } catch {
        formatter = new Intl.DateTimeFormat('en-US', options);
    }
    const parts = Object.fromEntries(formatter.formatToParts(moment).map((part) => [part.type, part.value]));
    return `${parts.year}-${parts.month}-${parts.day} ${parts.hour}:${parts.minute}:${parts.second}`;
}

/**
 * the quick ranges offered next to the calendars, counted back from `today`
 */
export function datePresets(today: Date, keys: DatePresetKey[] = DATE_PRESETS): DatePreset[] {
    const day = startOfDay(today);
    const ranges: Record<DatePresetKey, [Date, Date]> = {
        today: [day, day],
        yesterday: [addDays(day, -1), addDays(day, -1)],
        last7: [addDays(day, -6), day],
        last30: [addDays(day, -29), day],
        thisMonth: [new Date(day.getFullYear(), day.getMonth(), 1), day],
        lastMonth: [new Date(day.getFullYear(), day.getMonth() - 1, 1), new Date(day.getFullYear(), day.getMonth(), 0)],
    };
    return keys.map((key) => ({ key, from: ranges[key][0], to: ranges[key][1] }));
}

/**
 * the days a range covers, both ends counted
 */
export function countDays(from: Date, to: Date): number {
    return Math.round((startOfDay(to).getTime() - startOfDay(from).getTime()) / DAY) + 1;
}

/**
 * the same day at midnight
 */
export function startOfDay(date: Date): Date {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

/**
 * a day moved by whole days
 */
export function addDays(date: Date, days: number): Date {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);
}

/**
 * true when both are the same calendar day
 */
export function sameDay(first: Date | null | undefined, second: Date | null | undefined): boolean {
    return !!first && !!second && toIsoDate(first) === toIsoDate(second);
}

/**
 * true when the day lies outside `min` / `max` (`Y-m-d` strings)
 */
export function outsideBounds(date: Date, min?: string, max?: string): boolean {
    const day = toIsoDate(date);
    return (!!min && day < min.slice(0, 10)) || (!!max && day > max.slice(0, 10));
}

/**
 * the current time of day, rounded down to the minute step
 */
export function currentTime(now: Date, minuteStep = 1): string {
    const step = Math.min(Math.max(Math.trunc(minuteStep) || 1, 1), 60);
    return `${pad(now.getHours())}:${pad(Math.floor(now.getMinutes() / step) * step)}`;
}

/**
 * a day of the date part, in any of the accepted forms
 */
function parseDay(text: string, locale?: string): Date | null {
    let match = YMD.exec(text);
    if (match) return makeDate(Number(match[1]), Number(match[2]), Number(match[3]));
    match = DMY.exec(text);
    if (match) return makeDate(fullYear(match[3]), Number(match[2]), Number(match[1]));
    match = D_MONTH_Y.exec(text);
    if (match) {
        const month = monthNumber(match[2], locale);
        return month ? makeDate(Number(match[3]), month, Number(match[1])) : null;
    }
    match = MONTH_D_Y.exec(text);
    if (match) {
        const month = monthNumber(match[1], locale);
        return month ? makeDate(Number(match[3]), month, Number(match[2])) : null;
    }
    return null;
}

/**
 * a two-digit year as 20xx
 */
function fullYear(text: string): number {
    return text.length === 2 ? 2000 + Number(text) : Number(text);
}

/**
 * a real calendar day, or null (`31/02` is not one)
 */
function makeDate(year: number, month: number, day: number): Date | null {
    const date = new Date(year, month - 1, day);
    return date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day ? date : null;
}

/**
 * an hour and a minute as `HH:mm`, or null when out of range
 */
function makeTime(hour: number, minute: number): string | null {
    return hour < 24 && minute < 60 ? `${pad(hour)}:${pad(minute)}` : null;
}

/**
 * two read ends in order, or null when either is missing
 */
function orderRange(first: DateTimeParts | null, second: DateTimeParts | null): DateRangeParts | null {
    if (!first || !second) return null;
    return first.date <= second.date ? { start: first, end: second } : { start: second, end: first };
}

/**
 * a month name (long or short, English, Indonesian or the app locale) as 1-12, or null
 */
function monthNumber(name: string, locale?: string): number | null {
    const key = name.toLowerCase().replace(/\./g, '');
    const names = monthNames(locale);
    return names.get(key) ?? (key.length >= 3 ? (names.get(key.slice(0, 3)) ?? null) : null);
}

/**
 * every known month name and its three-letter start, mapped to 1-12
 */
function monthNames(locale?: string): Map<string, number> {
    const cacheKey = locale ?? '';
    const cached = monthCache.get(cacheKey);
    if (cached) return cached;
    const names = new Map<string, number>();
    for (const tag of new Set(['en', 'id', ...(locale ? [locale] : [])])) {
        for (const style of ['long', 'short'] as const) {
            const format = new Intl.DateTimeFormat(tag, { month: style, timeZone: 'UTC' });
            for (let month = 0; month < 12; month++) {
                const name = format
                    .format(new Date(Date.UTC(2026, month, 15)))
                    .toLowerCase()
                    .replace(/\./g, '');
                names.set(name, month + 1);
                if (name.length > 3 && !names.has(name.slice(0, 3))) names.set(name.slice(0, 3), month + 1);
            }
        }
    }
    monthCache.set(cacheKey, names);
    return names;
}
