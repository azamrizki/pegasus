/**
 * define import
 */
import type { CurveFactory } from 'd3-shape';
import type {
    CartesianViewBox,
    ChartScale,
    Coordinate,
    CurvePoint,
    CurveType,
    DataKey,
    Interval,
    LabelPosition,
    StackOffset,
    TickItem,
    VerticalAnchor,
} from '@/frontend/types/components/core/chart';

import * as d3Scales from 'd3-scale';
import {
    area as shapeArea,
    curveBasis,
    curveBasisClosed,
    curveBasisOpen,
    curveBumpX,
    curveBumpY,
    curveLinear,
    curveLinearClosed,
    curveMonotoneX,
    curveMonotoneY,
    curveNatural,
    curveStep,
    curveStepAfter,
    curveStepBefore,
    line as shapeLine,
    stack as shapeStack,
    stackOffsetExpand,
    stackOffsetNone,
    stackOffsetSilhouette,
    stackOffsetWiggle,
    stackOrderNone,
} from 'd3-shape';

/**
 * define variable
 *
 * Every function here is a port of the recharts 3.8 helper of the same name, so the numbers we put
 * in the svg are the ones recharts puts there.
 */
export const DEFAULT_Y_AXIS_WIDTH = 60;

/**
 * recharts' DefaultZIndexes: svg has no z-index, so each value is its own <g> layer, drawn in order
 */
export const Z_INDEX = {
    grid: -100,
    barBackground: -50,
    area: 100,
    cursorRectangle: 200,
    bar: 300,
    line: 400,
    axis: 500,
    scatter: 600,
    activeBar: 1000,
    cursorLine: 1100,
    activeDot: 1200,
    label: 2000,
} as const;

export const DEFAULT_Z_INDEXES: number[] = Object.values(Z_INDEX).sort((a, b) => a - b);

/**
 * number that is neither NaN nor infinite
 */
export function isWellBehavedNumber(value: unknown): value is number {
    return typeof value === 'number' && Number.isFinite(value);
}

/**
 * any number except NaN (recharts' isNumber)
 */
export function isNumber(value: unknown): value is number {
    return typeof value === 'number' && !Number.isNaN(value);
}

/**
 * null or undefined
 */
export function isNullish(value: unknown): value is null | undefined {
    return value === null || value === undefined;
}

/**
 * string or number
 */
export function isNumOrStr(value: unknown): value is number | string {
    return isNumber(value) || typeof value === 'string';
}

/**
 * a "12%" string
 */
export function isPercent(value: unknown): value is string {
    return typeof value === 'string' && value.indexOf('%') === value.length - 1;
}

/**
 * -1, 0 or 1
 */
export function mathSign(value: number): number {
    if (value === 0) return 0;
    return value > 0 ? 1 : -1;
}

/**
 * round to 4 decimals, the precision recharts writes into attributes
 */
export function round(value: number, precision = 4): number {
    const factor = 10 ** precision;
    const rounded = Math.round(value * factor) / factor;
    return Object.is(rounded, -0) ? 0 : rounded;
}

/**
 * resolve a number or a "10%" of `totalValue`
 */
export function getPercentValue(percent: unknown, totalValue: number, defaultValue = 0, validate = false): number {
    if (!isNumber(percent) && typeof percent !== 'string') return defaultValue;
    let value: number;
    if (isPercent(percent)) {
        value = (totalValue * parseFloat(percent.slice(0, -1))) / 100;
    } else {
        value = Number(percent);
    }
    if (Number.isNaN(value)) value = defaultValue;
    if (validate && value > totalValue) value = totalValue;
    return value;
}

/**
 * read a value with a dataKey: a property name (dot paths allowed) or an accessor function
 */
export function getValueByDataKey(obj: unknown, dataKey: DataKey | undefined, defaultValue?: unknown): any {
    if (isNullish(obj) || isNullish(dataKey)) return defaultValue;
    if (typeof dataKey === 'function') return dataKey(obj);
    const record = obj as Record<string | number, unknown>;
    if (dataKey in record) return record[dataKey] === undefined ? defaultValue : record[dataKey];
    if (typeof dataKey === 'string' && dataKey.includes('.')) {
        let current: unknown = obj;
        for (const part of dataKey.split('.')) {
            if (current == null || typeof current !== 'object') return defaultValue;
            current = (current as Record<string, unknown>)[part];
        }
        return current === undefined ? defaultValue : current;
    }
    return defaultValue;
}

/**
 * lodash-style sortBy on one iteratee (stable)
 */
export function sortBy<T>(items: readonly T[], iteratee: (item: T) => unknown): T[] {
    return items
        .map((item, index) => ({ item, index, key: iteratee(item) as any }))
        .sort((a, b) => (a.key < b.key ? -1 : a.key > b.key ? 1 : a.index - b.index))
        .map((entry) => entry.item);
}

/**
 * true when two entries share a value
 */
export function hasDuplicate(values: unknown[]): boolean {
    return new Set(values).size !== values.length;
}

/**
 * remove duplicates by an iteratee (recharts' getUniqPayload)
 */
export function uniqBy<T>(
    items: T[],
    option: boolean | ((entry: T) => unknown) | undefined,
    fallback: (entry: T) => unknown,
): T[] {
    if (option === false) return items;
    const by = typeof option === 'function' ? option : fallback;
    const seen = new Set<unknown>();
    return items.filter((item) => {
        const key = by(item);
        if (seen.has(key)) return false;
        seen.add(key);
        return true;
    });
}

/**
 * default name of a series: its `name`, else a string dataKey
 */
export function getTooltipNameProp(
    name: string | number | undefined,
    dataKey: DataKey | undefined,
): string | undefined {
    if (name) return String(name);
    if (typeof dataKey === 'string') return dataKey;
    return undefined;
}

/**
 * define nice ticks
 *
 * recharts computes these with decimal.js-light; `fix` trims binary float noise after every step so
 * plain numbers give the same results for chart data.
 */
function fix(value: number): number {
    return Number.isFinite(value) ? parseFloat(value.toPrecision(15)) : value;
}

/**
 * the digit count of a number: 1 for [1, 10), 0 for [0.1, 1), -1 for [0.01, 0.1)
 */
function getDigitCount(value: number): number {
    if (value === 0) return 1;
    return Math.floor(fix(Math.log10(Math.abs(value)))) + 1;
}

/**
 * numbers in [start, end) with a fixed step
 */
function rangeStep(start: number, end: number, step: number): number[] {
    let num = start;
    let i = 0;
    const result: number[] = [];
    while (num < end && i < 100000) {
        result.push(num);
        num = fix(num + step);
        i++;
    }
    return result;
}

/**
 * an easy to read step close to `roughStep` (10, 20, 25, ...)
 */
function getAdaptiveStep(roughStep: number, allowDecimals: boolean, correctionFactor: number): number {
    if (roughStep <= 0) return 0;
    const digitCount = getDigitCount(roughStep);
    const digitCountValue = fix(10 ** digitCount);
    const stepRatio = fix(roughStep / digitCountValue);
    const stepRatioScale = digitCount !== 1 ? 0.05 : 0.1;
    const amendStepRatio = fix((Math.ceil(fix(stepRatio / stepRatioScale)) + correctionFactor) * stepRatioScale);
    const formatStep = fix(amendStepRatio * digitCountValue);
    return allowDecimals ? formatStep : Math.ceil(formatStep);
}

/**
 * snaps the step to 1, 2, 2.5 or 5 at its order of magnitude (niceTicks="snap125")
 */
function getSnap125Step(roughStep: number, allowDecimals: boolean, correctionFactor: number): number {
    if (roughStep <= 0) return 0;
    const steps = [1, 2, 2.5, 5];
    const exponent = Math.floor(fix(Math.log10(Math.abs(roughStep))));
    let magnitude = fix(10 ** exponent);
    const normalized = fix(roughStep / magnitude);
    let index = steps.findIndex((s) => s >= normalized - 1e-10);
    if (index === -1) {
        magnitude = fix(magnitude * 10);
        index = 0;
    }
    index += correctionFactor;
    if (index >= steps.length) {
        const extra = Math.floor(index / steps.length);
        index %= steps.length;
        magnitude = fix(magnitude * 10 ** extra);
    }
    const formatStep = fix((steps[index] ?? 1) * magnitude);
    return allowDecimals ? formatStep : Math.ceil(formatStep);
}

/**
 * ticks around a single value (min === max)
 */
function getTickOfSingleValue(value: number, tickCount: number, allowDecimals: boolean): number[] {
    let step = 1;
    let middle = value;
    if (!Number.isInteger(value) && allowDecimals) {
        const abs = Math.abs(value);
        if (abs < 1) {
            step = fix(10 ** (getDigitCount(value) - 1));
            middle = fix(Math.floor(fix(middle / step)) * step);
        } else if (abs > 1) {
            middle = Math.floor(value);
        }
    } else if (value === 0) {
        middle = Math.floor((tickCount - 1) / 2);
    } else if (!allowDecimals) {
        middle = Math.floor(value);
    }
    const middleIndex = Math.floor((tickCount - 1) / 2);
    const ticks: number[] = [];
    for (let i = 0; i < tickCount; i++) ticks.push(fix(middle + (i - middleIndex) * step));
    return ticks;
}

/**
 * step, first and last tick that cover [min, max] with `tickCount` ticks
 */
function calculateStep(
    min: number,
    max: number,
    tickCount: number,
    allowDecimals: boolean,
    correctionFactor: number,
    stepFn: typeof getAdaptiveStep,
): { step: number; tickMin: number; tickMax: number } {
    if (!Number.isFinite((max - min) / (tickCount - 1))) return { step: 0, tickMin: 0, tickMax: 0 };
    const step = stepFn(fix((max - min) / (tickCount - 1)), allowDecimals, correctionFactor);
    let middle: number;
    if (min <= 0 && max >= 0) {
        middle = 0;
    } else {
        middle = fix((min + max) / 2);
        middle = fix(middle - fix(middle - step * Math.trunc(middle / step)));
    }
    let belowCount = Math.ceil(fix((middle - min) / step));
    let upCount = Math.ceil(fix((max - middle) / step));
    const scaleCount = belowCount + upCount + 1;
    if (scaleCount > tickCount) return calculateStep(min, max, tickCount, allowDecimals, correctionFactor + 1, stepFn);
    if (scaleCount < tickCount) {
        upCount = max > 0 ? upCount + (tickCount - scaleCount) : upCount;
        belowCount = max > 0 ? belowCount : belowCount + (tickCount - scaleCount);
    }
    return { step, tickMin: fix(middle - belowCount * step), tickMax: fix(middle + upCount * step) };
}

/**
 * nice ticks for [min, max]; the ticks may extend the interval (recharts' getNiceTickValues)
 */
export function getNiceTickValues(
    [min, max]: [number, number],
    tickCount = 6,
    allowDecimals = true,
    mode: 'auto' | 'adaptive' | 'snap125' = 'auto',
): number[] {
    const count = Math.max(tickCount, 2);
    const [cormin, cormax] = min > max ? [max, min] : [min, max];
    if (cormin === -Infinity || cormax === Infinity) {
        const values =
            cormax === Infinity
                ? [cormin, ...Array(tickCount - 1).fill(Infinity)]
                : [...Array(tickCount - 1).fill(-Infinity), cormax];
        return min > max ? values.reverse() : values;
    }
    if (cormin === cormax) return getTickOfSingleValue(cormin, tickCount, allowDecimals);
    const stepFn = mode === 'snap125' ? getSnap125Step : getAdaptiveStep;
    const { step, tickMin, tickMax } = calculateStep(cormin, cormax, count, allowDecimals, 0, stepFn);
    const values = rangeStep(tickMin, fix(tickMax + 0.1 * step), step);
    return min > max ? values.reverse() : values;
}

/**
 * ticks constrained to [min, max] (recharts' getTickValuesFixedDomain)
 */
export function getTickValuesFixedDomain(
    [min, max]: [number, number],
    tickCount: number,
    allowDecimals = true,
    mode: 'auto' | 'adaptive' | 'snap125' = 'auto',
): number[] {
    const [cormin, cormax] = min > max ? [max, min] : [min, max];
    if (cormin === -Infinity || cormax === Infinity) return [min, max];
    if (cormin === cormax) return [cormin];
    const stepFn = mode === 'snap125' ? getSnap125Step : getAdaptiveStep;
    const count = Math.max(tickCount, 2);
    const step = stepFn(fix((cormax - cormin) / (count - 1)), allowDecimals, 0);
    let values = [...rangeStep(cormin, cormax, step), cormax];
    if (!allowDecimals) values = values.map((value) => Math.round(value));
    return min > max ? values.reverse() : values;
}

/**
 * define scales
 */
type D3Scale = ((value: any) => number | undefined) & {
    domain: (...args: any[]) => any;
    range: (...args: any[]) => any;
    bandwidth?: () => number;
    ticks?: (count?: number) => unknown[];
};

/**
 * a configured d3 scale for recharts' scale type name ('band', 'point', 'linear', ...)
 */
export function createD3Scale(
    type: string | undefined,
    domain: unknown[],
    range: [number, number],
): D3Scale | undefined {
    if (!type) return undefined;
    const name = `scale${type.charAt(0).toUpperCase()}${type.slice(1)}`;
    const factory = (d3Scales as unknown as Record<string, () => D3Scale>)[name];
    if (typeof factory !== 'function') return undefined;
    const scale = factory();
    scale.domain(domain).range(range);
    return scale;
}

/**
 * immutable wrapper around a d3 scale (recharts' rechartsScaleFactory)
 */
export function toChartScale(d3Scale: D3Scale | undefined): ChartScale | undefined {
    if (!d3Scale) return undefined;
    const d3Range = d3Scale.range() as number[];
    const range: [number, number] = [Math.min(...d3Range), Math.max(...d3Range)];
    return {
        domain: () => d3Scale.domain(),
        range: () => range,
        bandwidth: d3Scale.bandwidth ? () => d3Scale.bandwidth!() : undefined,
        ticks: d3Scale.ticks ? (count?: number) => d3Scale.ticks!(count) : undefined,
        isInRange: (value: number) =>
            range[0] <= range[1] ? value >= range[0] && value <= range[1] : value >= range[1] && value <= range[0],
        map: (input, options) => {
            let base = d3Scale(input);
            if (base == null) return undefined;
            if (d3Scale.bandwidth && options?.position) {
                const bandWidth = d3Scale.bandwidth();
                if (options.position === 'middle') base += bandWidth / 2;
                else if (options.position === 'end') base += bandWidth;
            }
            return base;
        },
    };
}

/**
 * true when the scale is a band-like (category) scale
 */
export function isCategoricalAxis(layout: string, axisType: string): boolean {
    return (
        (layout === 'horizontal' && axisType === 'xAxis') ||
        (layout === 'vertical' && axisType === 'yAxis') ||
        (layout === 'centric' && axisType === 'angleAxis') ||
        (layout === 'radial' && axisType === 'radiusAxis')
    );
}

/**
 * smallest distance between two ticks, or the band width (recharts' getBandSizeOfAxis)
 */
export function getBandSizeOfAxis(
    scale: ChartScale | undefined,
    ticks: TickItem[] | undefined,
    isBar = false,
): number | undefined {
    if (scale?.bandwidth) {
        const bandWidth = scale.bandwidth();
        if (!isBar || bandWidth > 0) return bandWidth;
    }
    if (scale && ticks && ticks.length >= 2) {
        const ordered = sortBy(ticks, (tick) => tick.coordinate);
        let bandSize = Infinity;
        for (let i = 1; i < ordered.length; i++)
            bandSize = Math.min((ordered[i].coordinate || 0) - (ordered[i - 1].coordinate || 0), bandSize);
        return bandSize === Infinity ? 0 : bandSize;
    }
    return isBar ? undefined : 0;
}

/**
 * define stacking
 */
const offsetSign = (series: number[][][]) => {
    const n = series.length;
    if (n <= 0) return;
    const m = series[0]?.length ?? 0;
    for (let j = 0; j < m; ++j) {
        let positive = 0;
        let negative = 0;
        for (let i = 0; i < n; ++i) {
            const col = series[i]?.[j];
            if (col == null) continue;
            const value = Number.isNaN(col[1]) ? col[0] : col[1];
            if (value >= 0) {
                col[0] = positive;
                positive += value;
                col[1] = positive;
            } else {
                col[0] = negative;
                negative += value;
                col[1] = negative;
            }
        }
    }
};

const offsetPositive = (series: number[][][]) => {
    const n = series.length;
    if (n <= 0) return;
    const m = series[0]?.length ?? 0;
    for (let j = 0; j < m; ++j) {
        let positive = 0;
        for (let i = 0; i < n; ++i) {
            const col = series[i]?.[j];
            if (col == null) continue;
            const value = Number.isNaN(col[1]) ? col[0] : col[1];
            if (value >= 0) {
                col[0] = positive;
                positive += value;
                col[1] = positive;
            } else {
                col[0] = 0;
                col[1] = 0;
            }
        }
    }
};

const STACK_OFFSETS: Record<StackOffset, unknown> = {
    sign: offsetSign,
    expand: stackOffsetExpand,
    none: stackOffsetNone,
    silhouette: stackOffsetSilhouette,
    wiggle: stackOffsetWiggle,
    positive: offsetPositive,
};

/**
 * stacked [start, end] pairs per series (recharts' getStackedData)
 */
export function getStackedData(
    data: Record<string, unknown>[],
    keys: string[],
    offsetType: StackOffset,
): (number[][] & { key: string })[] {
    const stack = shapeStack<Record<string, unknown>, string>()
        .keys(keys)
        .value((d, key) => Number(getValueByDataKey(d, key, 0)))
        .order(stackOrderNone)
        .offset((STACK_OFFSETS[offsetType] ?? stackOffsetNone) as typeof stackOffsetNone);
    const result = stack(data) as unknown as (number[][] & { key: string })[];
    result.forEach((series, seriesIndex) => {
        series.forEach((point, pointIndex) => {
            const value = getValueByDataKey(data[pointIndex], keys[seriesIndex], 0);
            if (Array.isArray(value) && value.length === 2 && isNumber(value[0]) && isNumber(value[1])) {
                point[0] = value[0];
                point[1] = value[1];
            }
        });
    });
    return result;
}

/**
 * clamp a [start, end] pair into the domain
 */
export function truncateByDomain(value: number[], domain: unknown[] | undefined): number[] {
    if (!domain || domain.length !== 2 || !isNumber(domain[0]) || !isNumber(domain[1])) return value;
    const min = Math.min(domain[0], domain[1]);
    const max = Math.max(domain[0], domain[1]);
    const result = [value[0], value[1]];
    if (!isNumber(value[0]) || value[0] < min) result[0] = min;
    if (!isNumber(value[1]) || value[1] > max) result[1] = max;
    if (result[0] > max) result[0] = max;
    if (result[1] < min) result[1] = min;
    return result;
}

/**
 * define text measuring
 *
 * Like recharts, tick sizes come from a hidden <span> appended to <body>. The span is shared and
 * styles are assigned onto it, so an undefined font size keeps the last one: the same quirk recharts has.
 */
const MEASUREMENT_SPAN_ID = 'recharts_measurement_span';
const stringCache = new Map<string, { width: number; height: number }>();

/**
 * forget every measured size (the web fonts finished loading, so earlier sizes used a fallback font)
 */
export function clearStringCache(): void {
    stringCache.clear();
}

export interface TextStyle {
    fontSize?: string;
    letterSpacing?: string;
}

/**
 * rendered size of `text` in the body font
 */
export function getStringSize(
    text: string | number | null | undefined,
    style: TextStyle = {},
): { width: number; height: number } {
    if (text === undefined || text === null || typeof document === 'undefined') return { width: 0, height: 0 };
    const key = `${text}|${style.fontSize || ''}||||${style.letterSpacing || ''}|`;
    const cached = stringCache.get(key);
    if (cached) return cached;
    let span = document.getElementById(MEASUREMENT_SPAN_ID);
    if (!span) {
        span = document.createElement('span');
        span.setAttribute('id', MEASUREMENT_SPAN_ID);
        span.setAttribute('aria-hidden', 'true');
        document.body.appendChild(span);
    }
    Object.assign(
        span.style,
        { position: 'absolute', top: '-20000px', left: 0, padding: 0, margin: 0, border: 'none', whiteSpace: 'pre' },
        style,
    );
    span.textContent = `${text}`;
    const rect = span.getBoundingClientRect();
    const result = { width: rect.width, height: rect.height };
    if (stringCache.size >= 2000) stringCache.delete(stringCache.keys().next().value as string);
    stringCache.set(key, result);
    return result;
}

/**
 * width of a rotated box (recharts' getAngledRectangleWidth)
 */
function getAngledRectangleWidth({ width, height }: { width: number; height: number }, angle = 0): number {
    const normalized = ((angle % 180) + 180) % 180;
    const radians = (normalized * Math.PI) / 180;
    const threshold = Math.atan(height / width);
    const angledWidth =
        radians > threshold && radians < Math.PI - threshold ? height / Math.sin(radians) : width / Math.cos(radians);
    return Math.abs(angledWidth);
}

/**
 * define tick filtering
 */
function getTickBoundaries(viewBox: CartesianViewBox, sign: number, sizeKey: 'width' | 'height') {
    const isWidth = sizeKey === 'width';
    const { x, y, width, height } = viewBox;
    if (sign === 1) return { start: isWidth ? x : y, end: isWidth ? x + width : y + height };
    return { start: isWidth ? x + width : y + height, end: isWidth ? x : y };
}

/**
 * true when a tick of `getSize()` fits between start and end
 */
function isVisible(sign: number, position: number, getSize: () => number, start: number, end: number): boolean {
    if (sign * position < sign * start || sign * position > sign * end) return false;
    const size = getSize();
    return sign * (position - (sign * size) / 2 - start) >= 0 && sign * (position + (sign * size) / 2 - end) <= 0;
}

/**
 * every n-th item, starting with the first
 */
function getEveryNth<T>(array: T[], n: number): T[] {
    if (n < 1) return [];
    if (n === 1) return array;
    const result: T[] = [];
    for (let i = 0; i < array.length; i += n) if (array[i] !== undefined) result.push(array[i]);
    return result;
}

type TickSize = (tick: TickItem, index: number) => number;

/**
 * keep ticks from the end that do not collide (interval="preserveEnd")
 */
function getTicksEnd(
    sign: number,
    boundaries: { start: number; end: number },
    getTickSize: TickSize,
    ticks: TickItem[],
    minTickGap: number,
) {
    const result = ticks.slice();
    const { start } = boundaries;
    let { end } = boundaries;
    for (let i = result.length - 1; i >= 0; i--) {
        const initial = result[i];
        let entry = initial;
        let size: number | undefined;
        const getSize = () => (size ??= getTickSize(initial, i));
        if (i === result.length - 1) {
            const gap = sign * (entry.coordinate + (sign * getSize()) / 2 - end);
            result[i] = entry = { ...entry, tickCoord: gap > 0 ? entry.coordinate - gap * sign : entry.coordinate };
        } else {
            result[i] = entry = { ...entry, tickCoord: entry.coordinate };
        }
        if (entry.tickCoord != null && isVisible(sign, entry.tickCoord, getSize, start, end)) {
            end = entry.tickCoord - sign * (getSize() / 2 + minTickGap);
            result[i] = { ...entry, isShow: true };
        }
    }
    return result;
}

/**
 * keep ticks from the start that do not collide (interval="preserveStart" / "preserveStartEnd")
 */
function getTicksStart(
    sign: number,
    boundaries: { start: number; end: number },
    getTickSize: TickSize,
    ticks: TickItem[],
    minTickGap: number,
    preserveEnd: boolean,
) {
    const result = ticks.slice();
    const len = result.length;
    let { start, end } = boundaries;
    if (preserveEnd) {
        let tail = ticks[len - 1];
        if (tail != null) {
            const tailSize = getTickSize(tail, len - 1);
            const tailGap = sign * (tail.coordinate + (sign * tailSize) / 2 - end);
            result[len - 1] = tail = {
                ...tail,
                tickCoord: tailGap > 0 ? tail.coordinate - tailGap * sign : tail.coordinate,
            };
            if (tail.tickCoord != null && isVisible(sign, tail.tickCoord, () => tailSize, start, end)) {
                end = tail.tickCoord - sign * (tailSize / 2 + minTickGap);
                result[len - 1] = { ...tail, isShow: true };
            }
        }
    }
    const count = preserveEnd ? len - 1 : len;
    for (let i = 0; i < count; i++) {
        const initial = result[i];
        let entry = initial;
        let size: number | undefined;
        const getSize = () => (size ??= getTickSize(initial, i));
        if (i === 0) {
            const gap = sign * (entry.coordinate - (sign * getSize()) / 2 - start);
            result[i] = entry = { ...entry, tickCoord: gap < 0 ? entry.coordinate - gap * sign : entry.coordinate };
        } else {
            result[i] = entry = { ...entry, tickCoord: entry.coordinate };
        }
        if (entry.tickCoord != null && isVisible(sign, entry.tickCoord, getSize, start, end)) {
            start = entry.tickCoord + sign * (getSize() / 2 + minTickGap);
            result[i] = { ...entry, isShow: true };
        }
    }
    return result;
}

/**
 * every n-th tick, n as small as possible without collisions (interval="equidistantPreserveStart")
 */
function getEquidistantTicks(
    sign: number,
    boundaries: { start: number; end: number },
    getTickSize: TickSize,
    ticks: TickItem[],
    minTickGap: number,
) {
    const { start: initialStart, end } = boundaries;
    let index = 0;
    let stepsize = 1;
    let start = initialStart;
    while (stepsize <= ticks.length) {
        const entry = ticks[index];
        if (entry === undefined) return getEveryNth(ticks, stepsize);
        const i = index;
        let size: number | undefined;
        const getSize = () => (size ??= getTickSize(entry, i));
        const isShow = index === 0 || isVisible(sign, entry.coordinate, getSize, start, end);
        if (!isShow) {
            index = 0;
            start = initialStart;
            stepsize += 1;
        } else {
            start = entry.coordinate + sign * (getSize() / 2 + minTickGap);
            index += stepsize;
        }
    }
    return [];
}

/**
 * like getEquidistantTicks, anchored on the last tick (interval="equidistantPreserveEnd")
 */
function getEquidistantPreserveEndTicks(
    sign: number,
    boundaries: { start: number; end: number },
    getTickSize: TickSize,
    ticks: TickItem[],
    minTickGap: number,
) {
    const len = ticks.length;
    if (len === 0) return [];
    const { start: initialStart, end } = boundaries;
    for (let stepsize = 1; stepsize <= len; stepsize++) {
        const offset = (len - 1) % stepsize;
        let start = initialStart;
        let ok = true;
        for (let index = offset; index < len; index += stepsize) {
            const entry = ticks[index];
            if (entry == null) continue;
            let size: number | undefined;
            const getSize = () => (size ??= getTickSize(entry, index));
            const isShow = index === offset || isVisible(sign, entry.coordinate, getSize, start, end);
            if (!isShow) {
                ok = false;
                break;
            }
            start = entry.coordinate + sign * (getSize() / 2 + minTickGap);
        }
        if (ok) {
            const result: TickItem[] = [];
            for (let index = offset; index < len; index += stepsize)
                if (ticks[index] != null) result.push(ticks[index]);
            return result;
        }
    }
    return [];
}

export interface GetTicksOptions {
    tick: unknown;
    ticks: TickItem[] | undefined;
    viewBox: CartesianViewBox;
    minTickGap: number;
    orientation: string;
    interval: Interval;
    tickFormatter?: (value: any, index: number) => string;
    unit?: string;
    angle?: number;
}

/**
 * the ticks an axis shows after the interval rule drops colliding ones (recharts' getTicks)
 */
export function getTicks(options: GetTicksOptions, fontSize?: string, letterSpacing?: string): TickItem[] {
    const { tick, ticks, viewBox, minTickGap, orientation, interval, tickFormatter, unit, angle } = options;
    if (!ticks || !ticks.length || !tick) return [];
    if (isNumber(interval) || typeof document === 'undefined')
        return getEveryNth(ticks, (isNumber(interval) ? interval : 0) + 1);
    const sizeKey = orientation === 'top' || orientation === 'bottom' ? 'width' : 'height';
    const style = { fontSize, letterSpacing };
    const unitSize = unit && sizeKey === 'width' ? getStringSize(unit, style) : { width: 0, height: 0 };
    const getTickSize: TickSize = (content, index) => {
        const value = typeof tickFormatter === 'function' ? tickFormatter(content.value, index) : content.value;
        const size = getStringSize(value, style);
        if (sizeKey === 'width')
            return getAngledRectangleWidth(
                { width: size.width + unitSize.width, height: size.height + unitSize.height },
                angle,
            );
        return size.height;
    };
    const sign = ticks.length >= 2 ? mathSign(ticks[1].coordinate - ticks[0].coordinate) : 1;
    const boundaries = getTickBoundaries(viewBox, sign, sizeKey);
    if (interval === 'equidistantPreserveStart')
        return getEquidistantTicks(sign, boundaries, getTickSize, ticks, minTickGap);
    if (interval === 'equidistantPreserveEnd')
        return getEquidistantPreserveEndTicks(sign, boundaries, getTickSize, ticks, minTickGap);
    const candidates =
        interval === 'preserveStart' || interval === 'preserveStartEnd'
            ? getTicksStart(sign, boundaries, getTickSize, ticks, minTickGap, interval === 'preserveStartEnd')
            : getTicksEnd(sign, boundaries, getTickSize, ticks, minTickGap);
    return candidates.filter((entry) => entry.isShow);
}

/**
 * define shapes
 */
/**
 * svg path of a (rounded) rectangle, character for character what recharts writes
 */
export function getRectanglePath(
    x: number,
    y: number,
    width: number,
    height: number,
    radius: number | number[] | undefined,
): string {
    const r = round;
    const roundedWidth = round(width);
    const roundedHeight = round(height);
    const maxRadius = Math.min(Math.abs(roundedWidth) / 2, Math.abs(roundedHeight) / 2);
    const ySign = roundedHeight >= 0 ? 1 : -1;
    const xSign = roundedWidth >= 0 ? 1 : -1;
    const clockWise = (roundedHeight >= 0 && roundedWidth >= 0) || (roundedHeight < 0 && roundedWidth < 0) ? 1 : 0;
    if (maxRadius > 0 && Array.isArray(radius)) {
        const nr = [0, 0, 0, 0].map((_, i) => Math.min(radius[i] ?? 0, maxRadius));
        let path = `M${r(x)},${r(y + ySign * nr[0])}`;
        if (nr[0] > 0) path += `A ${r(nr[0])},${r(nr[0])},0,0,${r(clockWise)},${r(x + xSign * nr[0])},${r(y)}`;
        path += `L ${r(x + width - xSign * nr[1])},${r(y)}`;
        if (nr[1] > 0)
            path += `A ${r(nr[1])},${r(nr[1])},0,0,${r(clockWise)},\n        ${r(x + width)},${r(y + ySign * nr[1])}`;
        path += `L ${r(x + width)},${r(y + height - ySign * nr[2])}`;
        if (nr[2] > 0)
            path += `A ${r(nr[2])},${r(nr[2])},0,0,${r(clockWise)},\n        ${r(x + width - xSign * nr[2])},${r(y + height)}`;
        path += `L ${r(x + xSign * nr[3])},${r(y + height)}`;
        if (nr[3] > 0)
            path += `A ${r(nr[3])},${r(nr[3])},0,0,${r(clockWise)},\n        ${r(x)},${r(y + height - ySign * nr[3])}`;
        return `${path}Z`;
    }
    if (maxRadius > 0 && typeof radius === 'number' && radius > 0) {
        const n = Math.min(maxRadius, radius);
        return (
            `M ${r(x)},${r(y + ySign * n)}\n            A ${r(n)},${r(n)},0,0,${r(clockWise)},${r(x + xSign * n)},${r(y)}\n` +
            `            L ${r(x + width - xSign * n)},${r(y)}\n            A ${r(n)},${r(n)},0,0,${r(clockWise)},${r(x + width)},${r(y + ySign * n)}\n` +
            `            L ${r(x + width)},${r(y + height - ySign * n)}\n            A ${r(n)},${r(n)},0,0,${r(clockWise)},${r(x + width - xSign * n)},${r(y + height)}\n` +
            `            L ${r(x + xSign * n)},${r(y + height)}\n            A ${r(n)},${r(n)},0,0,${r(clockWise)},${r(x)},${r(y + height - ySign * n)} Z`
        );
    }
    return `M ${r(x)},${r(y)} h ${r(width)} v ${r(height)} h ${r(-width)} Z`;
}

const CURVE_FACTORIES: Record<string, CurveFactory> = {
    curveBasisClosed,
    curveBasisOpen,
    curveBasis,
    curveBumpX,
    curveBumpY,
    curveLinearClosed,
    curveLinear,
    curveMonotoneX,
    curveMonotoneY,
    curveNatural,
    curveStep,
    curveStepAfter,
    curveStepBefore,
};

/**
 * d3 curve for a recharts curve type; monotone and bump follow the layout
 */
function getCurveFactory(type: CurveType | CurveFactory, layout?: string): CurveFactory {
    if (typeof type === 'function') return type;
    const name = `curve${type.charAt(0).toUpperCase()}${type.slice(1)}`;
    if ((name === 'curveMonotone' || name === 'curveBump') && layout) {
        const factory = CURVE_FACTORIES[`${name}${layout === 'vertical' ? 'Y' : 'X'}`];
        if (factory) return factory;
    }
    return CURVE_FACTORIES[name] ?? curveLinear;
}

const defined = (p: { x?: number | null; y?: number | null } | null | undefined) =>
    !!p && isWellBehavedNumber(p.x) && isWellBehavedNumber(p.y);

/**
 * svg path of a line, or of an area when `baseLine` is given (recharts' Curve getPath)
 */
export function getCurvePath(options: {
    type?: CurveType | CurveFactory;
    points: (CurvePoint | Partial<Coordinate> | null)[];
    baseLine?: number | ({ x?: number | null; y?: number | null } | null)[];
    layout?: string;
    connectNulls?: boolean;
}): string | null {
    const { type = 'linear', points, baseLine, layout, connectNulls = false } = options;
    const curve = getCurveFactory(type, layout);
    const formatPoints = connectNulls ? points.filter(defined) : points;
    type P = { x: number; y: number; base?: Coordinate };
    if (Array.isArray(baseLine)) {
        const areaPoints = points.map((entry, index) => ({ ...entry, base: baseLine[index] })) as unknown as P[];
        const areaDefined = (d: P) => d.base != null && defined(d.base) && defined(d);
        const fn =
            layout === 'vertical'
                ? shapeArea<P>()
                      .y((d) => d.y)
                      .x1((d) => d.x)
                      .x0((d) => d.base!.x)
                : shapeArea<P>()
                      .x((d) => d.x)
                      .y1((d) => d.y)
                      .y0((d) => d.base!.y);
        return fn.defined(areaDefined).curve(curve)(connectNulls ? areaPoints.filter(areaDefined) : areaPoints);
    }
    if (isNumber(baseLine)) {
        const fn =
            layout === 'vertical'
                ? shapeArea<P>()
                      .y((d) => d.y)
                      .x1((d) => d.x)
                      .x0(baseLine)
                : shapeArea<P>()
                      .x((d) => d.x)
                      .y1((d) => d.y)
                      .y0(baseLine);
        return fn.defined(defined).curve(curve)(formatPoints as P[]);
    }
    return shapeLine<P>()
        .x((d) => d.x)
        .y((d) => d.y)
        .defined(defined)
        .curve(curve)(formatPoints as P[]);
}

/**
 * define text
 */
/**
 * first tspan `dy` for a vertical anchor (recharts' Text with lineHeight 1em, capHeight 0.71em)
 */
export function getStartDy(verticalAnchor: VerticalAnchor, lines: number): string {
    if (verticalAnchor === 'start') return '0.71em';
    if (verticalAnchor === 'middle') return `${((lines - 1) / 2) * -1 + 0.71 / 2}em`;
    return `${(lines - 1) * -1}em`;
}

/**
 * define labels
 */
/**
 * anchor point of a label placed against a box (recharts' getCartesianPosition)
 */
export function getCartesianPosition(
    viewBox: CartesianViewBox,
    position: LabelPosition | Coordinate | undefined,
    offset: number,
    parentViewBox?: CartesianViewBox,
    clamp = false,
): {
    x: number;
    y: number;
    horizontalAnchor: 'start' | 'middle' | 'end';
    verticalAnchor: VerticalAnchor;
    width?: number;
    height?: number;
} {
    const { x, y, width, height } = viewBox;
    const upperWidth = width;
    const lowerWidth = width;
    const upperX = x;
    const lowerX = x + (upperWidth - lowerWidth) / 2;
    const middleX = (upperX + lowerX) / 2;
    const midHeightWidth = (upperWidth + lowerWidth) / 2;
    const centerX = upperX + upperWidth / 2;
    const verticalSign = height >= 0 ? 1 : -1;
    const verticalOffset = verticalSign * offset;
    const verticalEnd: 'start' | 'end' = verticalSign > 0 ? 'end' : 'start';
    const verticalStart: 'start' | 'end' = verticalSign > 0 ? 'start' : 'end';
    const horizontalSign = upperWidth >= 0 ? 1 : -1;
    const horizontalOffset = horizontalSign * offset;
    const horizontalEnd: 'start' | 'end' = horizontalSign > 0 ? 'end' : 'start';
    const horizontalStart: 'start' | 'end' = horizontalSign > 0 ? 'start' : 'end';
    const sized = clamp && parentViewBox;
    if (position === 'top') {
        return {
            x: upperX + upperWidth / 2,
            y: y - verticalOffset,
            horizontalAnchor: 'middle',
            verticalAnchor: verticalEnd,
            ...(sized ? { height: Math.max(y - parentViewBox.y, 0), width: upperWidth } : {}),
        };
    }
    if (position === 'bottom') {
        return {
            x: lowerX + lowerWidth / 2,
            y: y + height + verticalOffset,
            horizontalAnchor: 'middle',
            verticalAnchor: verticalStart,
            ...(sized
                ? { height: Math.max(parentViewBox.y + parentViewBox.height - (y + height), 0), width: lowerWidth }
                : {}),
        };
    }
    if (position === 'left') {
        const result = {
            x: middleX - horizontalOffset,
            y: y + height / 2,
            horizontalAnchor: horizontalEnd,
            verticalAnchor: 'middle' as const,
        };
        return sized ? { ...result, width: Math.max(result.x - parentViewBox.x, 0), height } : result;
    }
    if (position === 'right') {
        const result = {
            x: middleX + midHeightWidth + horizontalOffset,
            y: y + height / 2,
            horizontalAnchor: horizontalStart,
            verticalAnchor: 'middle' as const,
        };
        return sized
            ? { ...result, width: Math.max(parentViewBox.x + parentViewBox.width - result.x, 0), height }
            : result;
    }
    const size = sized ? { width: midHeightWidth, height } : {};
    if (position === 'insideLeft')
        return {
            x: middleX + horizontalOffset,
            y: y + height / 2,
            horizontalAnchor: horizontalStart,
            verticalAnchor: 'middle',
            ...size,
        };
    if (position === 'insideRight') {
        return {
            x: middleX + midHeightWidth - horizontalOffset,
            y: y + height / 2,
            horizontalAnchor: horizontalEnd,
            verticalAnchor: 'middle',
            ...size,
        };
    }
    if (position === 'insideTop')
        return {
            x: upperX + upperWidth / 2,
            y: y + verticalOffset,
            horizontalAnchor: 'middle',
            verticalAnchor: verticalStart,
            ...size,
        };
    if (position === 'insideBottom') {
        return {
            x: lowerX + lowerWidth / 2,
            y: y + height - verticalOffset,
            horizontalAnchor: 'middle',
            verticalAnchor: verticalEnd,
            ...size,
        };
    }
    if (position === 'insideTopLeft')
        return {
            x: upperX + horizontalOffset,
            y: y + verticalOffset,
            horizontalAnchor: horizontalStart,
            verticalAnchor: verticalStart,
            ...size,
        };
    if (position === 'insideTopRight') {
        return {
            x: upperX + upperWidth - horizontalOffset,
            y: y + verticalOffset,
            horizontalAnchor: horizontalEnd,
            verticalAnchor: verticalStart,
            ...size,
        };
    }
    if (position === 'insideBottomLeft') {
        return {
            x: lowerX + horizontalOffset,
            y: y + height - verticalOffset,
            horizontalAnchor: horizontalStart,
            verticalAnchor: verticalEnd,
            ...size,
        };
    }
    if (position === 'insideBottomRight') {
        return {
            x: lowerX + lowerWidth - horizontalOffset,
            y: y + height - verticalOffset,
            horizontalAnchor: horizontalEnd,
            verticalAnchor: verticalEnd,
            ...size,
        };
    }
    if (position && typeof position === 'object') {
        return {
            x: x + getPercentValue(position.x, midHeightWidth),
            y: y + getPercentValue(position.y, height),
            horizontalAnchor: 'end',
            verticalAnchor: 'end',
            ...size,
        };
    }
    return { x: centerX, y: y + height / 2, horizontalAnchor: 'middle', verticalAnchor: 'middle', ...size };
}

/**
 * define animation
 */
const EASINGS: Record<string, [number, number, number, number]> = {
    linear: [0, 0, 1, 1],
    ease: [0.25, 0.1, 0.25, 1],
    'ease-in': [0.42, 0, 1, 1],
    'ease-out': [0.42, 0, 0.58, 1],
    'ease-in-out': [0, 0, 0.58, 1],
};

/**
 * recharts' cubic-bezier easing, solved with Newton's method
 */
export function createEasing(name: string): (t: number) => number {
    const [x1, y1, x2, y2] = EASINGS[name] ?? EASINGS.linear;
    const factor = (c1: number, c2: number) => [0, 3 * c1, 3 * c2 - 6 * c1, 3 * c1 - 3 * c2 + 1];
    const evaluate = (params: number[], t: number) => params.reduce((sum, param, i) => sum + param * t ** i, 0);
    const curveX = (t: number) => evaluate(factor(x1, x2), t);
    const curveY = (t: number) => evaluate(factor(y1, y2), t);
    const derCurveX = (t: number) => {
        const params = factor(x1, x2);
        return evaluate([...params.map((param, i) => param * i).slice(1), 0], t);
    };
    return (input: number) => {
        const t = input > 1 ? 1 : input;
        let x = t;
        for (let i = 0; i < 8; ++i) {
            const evalT = curveX(x) - t;
            const derVal = derCurveX(x);
            if (Math.abs(evalT - t) < 1e-4 || derVal < 1e-4) return curveY(x);
            x = Math.min(1, Math.max(0, x - evalT / derVal));
        }
        return curveY(x);
    };
}

/**
 * linear interpolation
 */
export function interpolate(from: number | null | undefined, to: number, t: number): number {
    if (from == null || !Number.isFinite(from)) return to;
    return from + (to - from) * t;
}

/**
 * svg attribute name for a camelCase React prop (strokeWidth → stroke-width)
 */
export function toSvgAttributes(props: Record<string, unknown> | undefined): Record<string, unknown> {
    const result: Record<string, unknown> = {};
    if (!props) return result;
    for (const [key, value] of Object.entries(props)) {
        if (
            value === undefined ||
            typeof value === 'function' ||
            (typeof value === 'object' && value !== null && key !== 'style')
        )
            continue;
        if (key === 'className' || key === 'class') continue;
        const name = /^(viewBox|preserveAspectRatio|gradientUnits|gradientTransform|clipPathUnits|patternUnits)$/.test(
            key,
        )
            ? key
            : key.replace(/[A-Z]/g, (m) => `-${m.toLowerCase()}`);
        result[name] = value;
    }
    return result;
}

/**
 * define registration
 */
/**
 * An object whose properties always read from `get()`. Chart parts register one of these as their
 * settings: the identity stays the same (so unregistering works) while every read stays reactive.
 */
export function live<T extends object>(get: () => T): T {
    return new Proxy({} as T, {
        get: (_, key) => Reflect.get(get(), key),
        has: (_, key) => Reflect.has(get(), key),
        ownKeys: () => Reflect.ownKeys(get()),
        getOwnPropertyDescriptor: (_, key) => {
            const descriptor = Reflect.getOwnPropertyDescriptor(get(), key);
            return descriptor ? { ...descriptor, configurable: true } : undefined;
        },
    });
}

/**
 * define polar
 */
const RADIAN = Math.PI / 180;

/**
 * point at `angle` degrees (counter-clockwise from 3 o'clock) and `radius` around a center
 */
export function polarToCartesian(cx: number, cy: number, radius: number, angle: number): Coordinate {
    return { x: cx + Math.cos(-RADIAN * angle) * radius, y: cy + Math.sin(-RADIAN * angle) * radius };
}
