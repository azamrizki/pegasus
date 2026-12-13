/**
 * define import
 */
import type { ChartConfig } from '@/frontend/components/ui/chart';
import type {
    ChartRange,
    ChartRow,
    ChartSeries,
    ChartTooltipOptions,
    ChartValueFormat,
} from '@/frontend/types/components/chart';

/**
 * define variable
 */
const PALETTE_SIZE = 5;

/**
 * the default color of the series at `index`: the theme's chart tokens, repeated after the fifth
 */
export function seriesColor(series: ChartSeries, index: number): string {
    return series.color ?? `var(--chart-${(index % PALETTE_SIZE) + 1})`;
}

/**
 * the ui/chart config of a series list, keyed by an internal key so any series name is a valid CSS variable
 */
export function toChartConfig(series: ChartSeries[], keyOf: (index: number) => string): ChartConfig {
    return Object.fromEntries(
        series.map((item, index) => [
            keyOf(index),
            { label: item.label ?? item.key, color: seriesColor(item, index), icon: item.icon },
        ]),
    );
}

/**
 * the internal key of the series at `index` (`--color-s0`, `--color-s1`, ...)
 */
export function seriesKey(index: number): string {
    return `s${index}`;
}

/**
 * the value of a row field
 */
export function field(row: ChartRow, key: string): unknown {
    return (row as Record<string, unknown>)[key];
}

/**
 * a row value as text: strings and numbers as they are, anything else empty
 */
export function text(value: unknown): string {
    return typeof value === 'string' || typeof value === 'number' ? String(value) : '';
}

/**
 * the tooltip options of a `tooltip` prop, or null when it is turned off
 */
export function tooltipOptions(tooltip: boolean | ChartTooltipOptions): ChartTooltipOptions | null {
    if (tooltip === false) return null;
    return tooltip === true ? {} : tooltip;
}

/**
 * the rows of the last `days` days, counted back from the newest date in `key` (chart-area-interactive)
 */
export function filterByRange<Row extends ChartRow>(rows: Row[], key: string, range: ChartRange | undefined): Row[] {
    if (!range?.days || !rows.length) return rows;
    const times = rows.map((row) => Date.parse(String(field(row, key))));
    const newest = Math.max(...times.filter((time) => !Number.isNaN(time)));
    if (!Number.isFinite(newest)) return rows;
    const start = newest - range.days * 86_400_000;
    return rows.filter((_, index) => (times[index] ?? 0) >= start);
}

/**
 * the default value format: whole and decimal numbers in the app locale, so server and browser render the same text
 */
export function numberFormat(locale: string): ChartValueFormat {
    const formatter = new Intl.NumberFormat(locale);
    return (value: number) => formatter.format(value);
}

/**
 * the inline style that hands a `height` prop to the chart CSS (`--chart-height`)
 */
export function heightStyle(height: number | string | undefined): string | undefined {
    if (height === undefined) return undefined;
    return `--chart-height: ${typeof height === 'number' ? `${height}px` : height}`;
}

/** the row field the chart components add to pie and radial rows: the internal category key (`c0`, `c1`, ...) */
export const CATEGORY_KEY = 'chartCategory';

/**
 * pie / radial rows keyed by an internal category key, with their fill, plus the config of those keys: labels,
 * colors and icons come from the `series` entry whose key is the row's `name` value
 */
export function categoryRows(
    data: ChartRow[],
    name: string,
    series: ChartSeries[],
): { rows: Record<string, unknown>[]; config: ChartConfig; nameKey: string } {
    const config: ChartConfig = {};
    const rows = data.map((row, index) => {
        const value = text(field(row, name));
        const entry = series.find((item) => item.key === value);
        const key = `c${index}`;
        const color = entry?.color ?? (field(row, 'fill') as string | undefined) ?? seriesColor({ key: value }, index);
        config[key] = { label: entry?.label ?? value, color, icon: entry?.icon };
        return { ...(row as Record<string, unknown>), [CATEGORY_KEY]: key, fill: color };
    });
    return { rows, config, nameKey: CATEGORY_KEY };
}
