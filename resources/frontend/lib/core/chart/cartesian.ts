/**
 * define import
 */
import type {
    AxisDomain,
    AxisId,
    AxisModel,
    BarRectangleItem,
    CartesianAxisSettings,
    ChartLayout,
    ChartName,
    ChartOffset,
    ChartScale,
    CurvePoint,
    GraphicalItemSettings,
    LegendSettings,
    Margin,
    StackOffset,
    TickItem,
} from '@/frontend/types/components/core/chart';

import {
    DEFAULT_Y_AXIS_WIDTH,
    createD3Scale,
    getBandSizeOfAxis,
    getNiceTickValues,
    getPercentValue,
    getStackedData,
    getTickValuesFixedDomain,
    getTicks,
    getValueByDataKey,
    hasDuplicate,
    isCategoricalAxis,
    isNullish,
    isNumber,
    isNumOrStr,
    isWellBehavedNumber,
    mathSign,
    toChartScale,
    truncateByDomain,
} from './util';

/**
 * define types
 */
export interface CartesianInput {
    chartName: ChartName;
    layout: ChartLayout;
    data: unknown[];
    margin: Required<Margin>;
    width: number;
    height: number;
    xAxes: CartesianAxisSettings[];
    yAxes: CartesianAxisSettings[];
    items: GraphicalItemSettings[];
    legendSettings: LegendSettings | null;
    legendSize: { width: number; height: number };
    barCategoryGap: number | string;
    barGap: number | string;
    barSize: number | string | undefined;
    maxBarSize: number | undefined;
    stackOffset: StackOffset;
    reverseStackOrder: boolean;
    tooltipAxisId: AxisId;
}

export interface StackGroup {
    stackedData: (number[][] & { key: string })[];
    items: GraphicalItemSettings[];
}

export interface CartesianModel {
    offset: ChartOffset;
    xAxes: Map<AxisId, AxisModel>;
    yAxes: Map<AxisId, AxisModel>;
    /** stack groups per numerical axis, keyed `${axisType}:${axisId}` then by stackId */
    stackGroups: Map<string, Record<string, StackGroup>>;
    tooltipAxis: AxisModel | undefined;
    tooltipTicks: TickItem[] | undefined;
}

/**
 * define variable
 *
 * Settings used when a chart has no explicit <XAxis> / <YAxis> (recharts' implicitXAxis / implicitYAxis).
 */
const implicitAxis = {
    allowDataOverflow: false,
    allowDecimals: true,
    allowDuplicatedCategory: true,
    angle: 0,
    dataKey: undefined,
    hide: true,
    includeHidden: false,
    interval: 'preserveEnd',
    minTickGap: 5,
    mirror: false,
    name: undefined,
    reversed: false,
    scale: 'auto',
    tick: true,
    tickCount: 5,
    tickFormatter: undefined,
    ticks: undefined,
    unit: undefined,
    niceTicks: 'auto',
    height: 30,
    width: DEFAULT_Y_AXIS_WIDTH,
} as const;

export function implicitXAxis(id: AxisId): CartesianAxisSettings {
    return {
        ...implicitAxis,
        id,
        axisType: 'xAxis',
        domain: undefined,
        orientation: 'bottom',
        padding: { left: 0, right: 0 },
        type: 'category',
    };
}

export function implicitYAxis(id: AxisId): CartesianAxisSettings {
    return {
        ...implicitAxis,
        id,
        axisType: 'yAxis',
        domain: [0, 'auto'],
        orientation: 'left',
        padding: { top: 0, bottom: 0 },
        type: 'number',
    };
}

const DEFAULT_NUMERIC_DOMAIN: AxisDomain = [0, 'auto'];
const MIN_VALUE_REG = /^dataMin[\s]*-[\s]*([0-9]+([.]{1}[0-9]+){0,1})$/;
const MAX_VALUE_REG = /^dataMax[\s]*\+[\s]*([0-9]+([.]{1}[0-9]+){0,1})$/;

/**
 * define domain
 */
function isWellFormedNumberDomain(value: unknown): value is [number, number] {
    return Array.isArray(value) && value.length === 2 && isWellBehavedNumber(value[0]) && isWellBehavedNumber(value[1]);
}

/**
 * [min, max] over every domain given
 */
function mergeDomains(...domains: ([number, number] | undefined)[]): [number, number] | undefined {
    const all = domains.filter(Boolean) as [number, number][];
    if (!all.length) return undefined;
    const values = all.flat();
    return [Math.min(...values), Math.max(...values)];
}

/**
 * number from a number, numeric string or Date
 */
function makeNumber(value: unknown): number | undefined {
    if (isNumOrStr(value) || value instanceof Date) {
        const n = Number(value);
        if (isWellBehavedNumber(n)) return n;
    }
    return undefined;
}

/**
 * [n, n] for a value, [a, b] for a range value
 */
function makeDomain(value: unknown): [number, number] | undefined {
    if (Array.isArray(value)) {
        const attempt = [makeNumber(value[0]), makeNumber(value[1])];
        return isWellFormedNumberDomain(attempt) ? attempt : undefined;
    }
    const n = makeNumber(value);
    return n == null ? undefined : [n, n];
}

/**
 * the domain the axis asks for (recharts' getDomainDefinition)
 */
function getDomainDefinition(axis: CartesianAxisSettings): AxisDomain {
    if (axis.domain != null) return axis.domain;
    if (axis.ticks != null) {
        if (axis.type === 'number') {
            const values = axis.ticks.map(makeNumber).filter((v): v is number => v != null);
            return [Math.min(...values), Math.max(...values)];
        }
        if (axis.type === 'category') return axis.ticks.map(String);
    }
    return DEFAULT_NUMERIC_DOMAIN;
}

/**
 * a user domain that does not need the data (only with allowDataOverflow)
 */
function domainWithoutData(definition: AxisDomain, allowDataOverflow: boolean): [number, number] | undefined {
    if (!allowDataOverflow || typeof definition === 'function') return undefined;
    if (Array.isArray(definition) && definition.length === 2) {
        const [min, max] = definition;
        if (typeof min === 'function' || typeof max === 'function') return undefined;
        const candidate = [isWellBehavedNumber(min) ? min : undefined, isWellBehavedNumber(max) ? max : undefined];
        if (isWellFormedNumberDomain(candidate)) return candidate;
    }
    return undefined;
}

/**
 * user domain resolved against the data domain (recharts' parseNumericalUserDomain)
 */
function parseNumericalUserDomain(
    definition: AxisDomain,
    dataDomain: [number, number] | undefined,
    allowDataOverflow: boolean,
): [number, number] | undefined {
    if (!allowDataOverflow && dataDomain == null) return undefined;
    const extend = (domain: [number, number]): [number, number] =>
        allowDataOverflow || !dataDomain
            ? domain
            : [Math.min(domain[0], dataDomain[0]), Math.max(domain[1], dataDomain[1])];
    if (typeof definition === 'function' && dataDomain != null) {
        try {
            const result = definition(dataDomain, allowDataOverflow);
            if (isWellFormedNumberDomain(result)) return extend(result);
        } catch {
            /** fall back to the data */
        }
    }
    if (Array.isArray(definition) && definition.length === 2) {
        const resolve = (provided: unknown, side: 0 | 1): number | undefined => {
            const reg = side === 0 ? MIN_VALUE_REG : MAX_VALUE_REG;
            if (provided === 'auto')
                return dataDomain == null ? undefined : side === 0 ? Math.min(...dataDomain) : Math.max(...dataDomain);
            if (isNumber(provided)) return provided;
            if (typeof provided === 'function') {
                try {
                    return dataDomain != null ? provided(dataDomain[side]) : undefined;
                } catch {
                    return undefined;
                }
            }
            if (typeof provided === 'string' && reg.test(provided)) {
                const match = reg.exec(provided);
                if (match?.[1] == null || dataDomain == null) return undefined;
                return side === 0 ? dataDomain[0] - Number(match[1]) : dataDomain[1] + Number(match[1]);
            }
            return dataDomain?.[side];
        };
        const candidate = [resolve(definition[0], 0), resolve(definition[1], 1)];
        if (isWellFormedNumberDomain(candidate)) return dataDomain == null ? candidate : extend(candidate);
    }
    return undefined;
}

/**
 * define items
 */
function itemsOfAxis(items: GraphicalItemSettings[], axis: CartesianAxisSettings): GraphicalItemSettings[] {
    return items
        .filter((item) => (axis.axisType === 'xAxis' ? item.xAxisId === axis.id : item.yAxisId === axis.id))
        .filter((item) => axis.includeHidden || !item.hide);
}

/**
 * data shown on the axis: the items' own data, else the chart data
 */
function displayedDataOf(items: GraphicalItemSettings[], chartData: unknown[]): unknown[] {
    const itemData = items.map((item) => item.data).filter(Boolean) as unknown[][];
    if (itemData.length > 0) return itemData.flat(1);
    return chartData;
}

/**
 * values read with the axis or item dataKeys (recharts' combineAppliedValues)
 */
function appliedValuesOf(
    data: unknown[],
    axis: CartesianAxisSettings,
    items: GraphicalItemSettings[],
): { value: unknown }[] {
    if (axis.dataKey != null) return data.map((entry) => ({ value: getValueByDataKey(entry, axis.dataKey) }));
    if (items.length > 0)
        return items.flatMap((item) => data.map((entry) => ({ value: getValueByDataKey(entry, item.dataKey) })));
    return data.map((entry) => ({ value: entry }));
}

/**
 * stack groups of the numerical axis (recharts' combineStackGroups)
 */
function computeStackGroups(
    input: CartesianInput,
    axis: CartesianAxisSettings,
    tooltipAxis: CartesianAxisSettings,
): Record<string, StackGroup> {
    const stacked = itemsOfAxis(input.items, axis).filter(
        (item) => (item.type === 'area' || item.type === 'bar') && item.stackId != null,
    );
    const groups: Record<string, GraphicalItemSettings[]> = {};
    for (const item of stacked) (groups[item.stackId!] ??= []).push(item);
    const known = new Map<unknown, Record<string, unknown>>();
    for (const item of stacked) {
        const data = item.data ?? input.data;
        if (!data?.length) continue;
        data.forEach((entry, index) => {
            const key =
                tooltipAxis.dataKey == null || tooltipAxis.allowDuplicatedCategory
                    ? index
                    : String(getValueByDataKey(entry, tooltipAxis.dataKey, null));
            const current = known.get(key) ?? {};
            current[item.id] = getValueByDataKey(entry, item.dataKey, 0);
            known.set(key, current);
        });
    }
    const displayed = Array.from(known.values());
    const result: Record<string, StackGroup> = {};
    for (const [stackId, groupItems] of Object.entries(groups)) {
        const ordered = input.reverseStackOrder ? [...groupItems].reverse() : groupItems;
        result[stackId] = {
            stackedData: getStackedData(
                displayed,
                ordered.map((item) => item.id),
                input.stackOffset,
            ),
            items: ordered,
        };
    }
    return result;
}

/**
 * [min, max] over every stacked series (recharts' getDomainOfStackGroups)
 */
function domainOfStackGroups(groups: Record<string, StackGroup>): [number, number] | undefined {
    let min = Infinity;
    let max = -Infinity;
    for (const group of Object.values(groups)) {
        for (const series of group.stackedData) {
            const flat = (series as unknown as number[][]).flat().filter(isNumber);
            if (!flat.length) continue;
            const s = [Math.min(...flat), Math.max(...flat)];
            if (!isWellBehavedNumber(s[0]) || !isWellBehavedNumber(s[1])) continue;
            min = Math.min(min, s[0]);
            max = Math.max(max, s[1]);
        }
    }
    const domain: [number, number] = [min === Infinity ? 0 : min, max === -Infinity ? 0 : max];
    if (domain[0] === 0 && domain[1] === 0) return undefined;
    return domain;
}

/**
 * [min, max] of the plain (not stacked) values on the axis
 */
function domainOfValues(
    data: unknown[],
    axis: CartesianAxisSettings,
    items: GraphicalItemSettings[],
): [number, number] | undefined {
    let lower: number | undefined;
    let upper: number | undefined;
    const add = (domain: [number, number] | undefined) => {
        if (!domain) return;
        lower = lower == null ? domain[0] : Math.min(lower, domain[0]);
        upper = upper == null ? domain[1] : Math.max(upper, domain[1]);
    };
    const plain = items.filter((item) => item.stackId == null);
    if (plain.length > 0)
        for (const entry of data)
            for (const item of plain) add(makeDomain(getValueByDataKey(entry, axis.dataKey ?? item.dataKey)));
    if (axis.dataKey != null) for (const entry of data) add(makeDomain(getValueByDataKey(entry, axis.dataKey)));
    return isWellBehavedNumber(lower) && isWellBehavedNumber(upper) ? [lower, upper] : undefined;
}

/**
 * define axis model
 */
function realScaleTypeOf(axis: CartesianAxisSettings, hasBar: boolean, chartName: ChartName): string | undefined {
    if (axis.scale === 'auto') {
        if (
            axis.type === 'category' &&
            (chartName === 'LineChart' || chartName === 'AreaChart' || (chartName === 'ComposedChart' && !hasBar))
        )
            return 'point';
        if (axis.type === 'category') return 'band';
        return 'linear';
    }
    return axis.scale;
}

/**
 * ticks placed by the scale (shared shape of recharts' four tick generators)
 */
function mapTicks(
    values: unknown[],
    scale: ChartScale,
    offset: number,
    valueOf?: (entry: unknown) => unknown,
    scaleContent?: (entry: unknown) => unknown,
) {
    const result: TickItem[] = [];
    values.forEach((entry, index) => {
        const scaled = scale.map(scaleContent ? scaleContent(entry) : entry);
        if (!isWellBehavedNumber(scaled)) return;
        result.push({ coordinate: scaled + offset, value: valueOf ? valueOf(entry) : entry, index, offset });
    });
    return result;
}

/**
 * domain, scale and ticks of one axis
 */
function computeAxis(
    input: CartesianInput,
    axis: CartesianAxisSettings,
    offset: ChartOffset,
    stackGroups: Record<string, StackGroup> | undefined,
    position: { x: number; y: number },
): AxisModel {
    const { layout, chartName } = input;
    const items = itemsOfAxis(input.items, axis);
    const data = displayedDataOf(items, input.data);
    const applied = appliedValuesOf(data, axis, items);
    const isCategorical = isCategoricalAxis(layout, axis.axisType);
    const hasBar = input.items.some((item) => item.type === 'bar');

    /** domain */
    let domain: unknown[] | undefined;
    if (isCategorical && axis.dataKey == null) {
        domain = data.map((_, i) => i);
    } else if (axis.type === 'category') {
        const categorical = applied
            .map((item) => (isNumOrStr(item.value) || item.value instanceof Date ? item.value : undefined))
            .filter((v) => v != null);
        if (isCategorical && (axis.dataKey == null || (axis.allowDuplicatedCategory && hasDuplicate(categorical))))
            domain = applied.map((_, i) => i);
        else if (axis.allowDuplicatedCategory) domain = categorical;
        else domain = Array.from(new Set(categorical));
    } else if (input.stackOffset === 'expand') {
        domain = [0, 1];
    } else {
        const definition = getDomainDefinition(axis);
        const fromUser = domainWithoutData(definition, axis.allowDataOverflow);
        if (fromUser) {
            domain = fromUser;
        } else {
            const includeStacks =
                (layout === 'vertical' && axis.axisType === 'xAxis') ||
                (layout === 'horizontal' && axis.axisType === 'yAxis');
            const stacks = includeStacks && stackGroups ? domainOfStackGroups(stackGroups) : undefined;
            domain = parseNumericalUserDomain(
                definition,
                mergeDomains(stacks, domainOfValues(data, axis, items)),
                axis.allowDataOverflow,
            );
        }
    }
    if (!data.length && domain === undefined) domain = undefined;

    /** nice ticks */
    const realScaleType = realScaleTypeOf(axis, hasBar, chartName);
    let niceTicks: number[] | undefined;
    if (axis.niceTicks !== 'none') {
        const definition = getDomainDefinition(axis);
        const hasAuto = Array.isArray(definition) && (definition[0] === 'auto' || definition[1] === 'auto');
        const mode = axis.niceTicks === 'snap125' ? 'snap125' : 'adaptive';
        if (
            (axis.niceTicks !== 'auto' || realScaleType === 'linear') &&
            axis.tickCount &&
            isWellFormedNumberDomain(domain)
        ) {
            if (hasAuto) niceTicks = getNiceTickValues(domain, axis.tickCount, axis.allowDecimals, mode);
            else if (axis.type === 'number')
                niceTicks = getTickValuesFixedDomain(domain, axis.tickCount, axis.allowDecimals, mode);
        }
    }
    let scaleDomain = domain;
    if (axis.type === 'number' && isWellFormedNumberDomain(domain) && niceTicks?.length) {
        scaleDomain = [
            Math.min(domain[0], niceTicks[0] ?? 0),
            Math.max(domain[1], niceTicks[niceTicks.length - 1] ?? 0),
        ];
    }
    if (realScaleType === 'linear' && scaleDomain && !isWellFormedNumberDomain(scaleDomain)) {
        const numbers = scaleDomain.filter(isWellBehavedNumber);
        scaleDomain = numbers.length ? [Math.min(...numbers), Math.max(...numbers)] : undefined;
    }

    /** range */
    const padding = axisPadding(input, axis, applied, offset);
    let range: [number, number];
    if (axis.axisType === 'xAxis') range = [offset.left + padding[0], offset.left + offset.width - padding[1]];
    else if (layout === 'horizontal') range = [offset.top + offset.height - padding[1], offset.top + padding[0]];
    else range = [offset.top + padding[0], offset.top + offset.height - padding[1]];
    const rangeWithReverse: [number, number] = axis.reversed ? [range[1], range[0]] : range;

    /** scale and ticks */
    const scale = scaleDomain ? toChartScale(createD3Scale(realScaleType, scaleDomain, rangeWithReverse)) : undefined;
    const values = applied.map((item) => item.value);
    const categoricalDomain =
        axis.dataKey != null && isCategorical && (axis.type === 'number' || axis.scale !== 'auto') ? values : undefined;
    const duplicateDomain =
        axis.dataKey &&
        isCategorical &&
        axis.type === 'category' &&
        axis.allowDuplicatedCategory &&
        hasDuplicate(values)
            ? values
            : undefined;
    let itemTicks: TickItem[] | undefined;
    let axisTicks: TickItem[] | undefined;
    if (scale) {
        const fromDomain = (offsetValue: number) =>
            mapTicks(scale.domain(), scale, offsetValue, (entry) =>
                duplicateDomain ? duplicateDomain[entry as number] : entry,
            );
        if (range[0] !== range[1]) {
            if (isCategorical && categoricalDomain) itemTicks = mapTicks(categoricalDomain, scale, 0);
            else if (scale.ticks) itemTicks = mapTicks(scale.ticks(axis.tickCount), scale, 0);
            else itemTicks = fromDomain(0);
        }
        const bandOffset = axis.type === 'category' && scale.bandwidth ? scale.bandwidth() / 2 : 0;
        const userTicks = axis.ticks ?? niceTicks;
        if (userTicks) {
            axisTicks = mapTicks(userTicks, scale, bandOffset, undefined, (entry) =>
                duplicateDomain ? duplicateDomain.indexOf(entry) : entry,
            );
        } else if (isCategorical && categoricalDomain) axisTicks = mapTicks(categoricalDomain, scale, bandOffset);
        else if (scale.ticks) axisTicks = mapTicks(scale.ticks(axis.tickCount), scale, bandOffset);
        else axisTicks = fromDomain(bandOffset);
    }
    const isX = axis.axisType === 'xAxis';
    return {
        settings: axis,
        realScaleType,
        domain: scaleDomain,
        range: rangeWithReverse,
        scale,
        niceTicks,
        isCategorical,
        categoricalDomain,
        duplicateDomain,
        itemTicks,
        axisTicks,
        bandSize: getBandSizeOfAxis(scale, itemTicks) ?? 0,
        x: position.x,
        y: position.y,
        width: isX ? offset.width : axis.width,
        height: isX ? axis.height : offset.height,
    };
}

/**
 * [start, end] padding of an axis range, including padding="gap" / "no-gap"
 */
function axisPadding(
    input: CartesianInput,
    axis: CartesianAxisSettings,
    applied: { value: unknown }[],
    offset: ChartOffset,
): [number, number] {
    const { padding } = axis;
    let calculated = 0;
    if (typeof padding === 'string' && axis.type === 'number') {
        const sorted = applied
            .map((item) => makeNumber(item.value))
            .filter((v): v is number => v != null)
            .sort((a, b) => a - b);
        const diff = sorted.length ? sorted[sorted.length - 1] - sorted[0] : 0;
        if (diff !== 0) {
            let smallest = Infinity;
            for (let i = 0; i < sorted.length - 1; i++) smallest = Math.min(smallest, sorted[i + 1] - sorted[i]);
            const ratio = smallest / diff;
            if (isWellBehavedNumber(ratio)) {
                const rangeWidth = input.layout === 'vertical' ? offset.height : offset.width;
                if (padding === 'gap') calculated = (ratio * rangeWidth) / 2;
                else {
                    const gap = getPercentValue(input.barCategoryGap, ratio * rangeWidth);
                    const halfBand = (ratio * rangeWidth) / 2;
                    calculated = halfBand - gap - ((halfBand - gap) / rangeWidth) * gap;
                }
            }
        }
    }
    if (typeof padding === 'string') return [calculated, calculated];
    if (axis.axisType === 'xAxis') return [(padding.left ?? 0) + calculated, (padding.right ?? 0) + calculated];
    return [(padding.top ?? 0) + calculated, (padding.bottom ?? 0) + calculated];
}

/**
 * define offset
 */
function computeOffset(input: CartesianInput): ChartOffset {
    const sum = (axes: CartesianAxisSettings[], orientation: string, size: 'width' | 'height') =>
        axes.reduce(
            (total, axis) =>
                axis.orientation === orientation && !axis.mirror && !axis.hide ? total + axis[size] : total,
            0,
        );
    const offset = {
        top: input.margin.top + sum(input.xAxes, 'top', 'height'),
        bottom: input.margin.bottom + sum(input.xAxes, 'bottom', 'height'),
        left: input.margin.left + sum(input.yAxes, 'left', 'width'),
        right: input.margin.right + sum(input.yAxes, 'right', 'width'),
    };
    const brushBottom = offset.bottom;
    const legend = input.legendSettings;
    const size = input.legendSize;
    if (legend && (size.width || size.height)) {
        const { align, verticalAlign, layout } = legend;
        if ((layout === 'vertical' || (layout === 'horizontal' && verticalAlign === 'middle')) && align !== 'center') {
            offset[align] += size.width || 0;
        } else if (
            (layout === 'horizontal' || (layout === 'vertical' && align === 'center')) &&
            verticalAlign !== 'middle'
        ) {
            offset[verticalAlign] += size.height || 0;
        }
    }
    return {
        ...offset,
        brushBottom,
        width: Math.max(input.width - offset.left - offset.right, 0),
        height: Math.max(input.height - offset.top - offset.bottom, 0),
    };
}

/**
 * x/y of each registered axis box, stacking axes that share an orientation
 */
function axisPositions(input: CartesianInput, offset: ChartOffset): Map<string, { x: number; y: number }> {
    const result = new Map<string, { x: number; y: number }>();
    const compare = (a: CartesianAxisSettings, b: CartesianAxisSettings) => (a.id < b.id ? -1 : a.id > b.id ? 1 : 0);
    for (const orientation of ['top', 'bottom'] as const) {
        for (const mirror of [false, true]) {
            let position: number | undefined;
            for (const axis of input.xAxes
                .filter((a) => a.orientation === orientation && a.mirror === mirror)
                .sort(compare)) {
                position ??= orientation === 'top' ? offset.top : input.height - offset.bottom;
                const needSpace = (orientation === 'top' && !mirror) || (orientation === 'bottom' && mirror);
                result.set(`xAxis:${axis.id}`, { x: offset.left, y: position - Number(needSpace) * axis.height });
                position += (needSpace ? -1 : 1) * axis.height;
            }
        }
    }
    for (const orientation of ['left', 'right'] as const) {
        for (const mirror of [false, true]) {
            let position: number | undefined;
            for (const axis of input.yAxes
                .filter((a) => a.orientation === orientation && a.mirror === mirror)
                .sort(compare)) {
                position ??= orientation === 'left' ? offset.left : input.width - offset.right;
                const needSpace = (orientation === 'left' && !mirror) || (orientation === 'right' && mirror);
                result.set(`yAxis:${axis.id}`, { x: position - Number(needSpace) * axis.width, y: offset.top });
                position += (needSpace ? -1 : 1) * axis.width;
            }
        }
    }
    return result;
}

/**
 * define model
 */
export function computeCartesian(input: CartesianInput): CartesianModel {
    const offset = computeOffset(input);
    const positions = axisPositions(input, offset);
    const xSettings = new Map<AxisId, CartesianAxisSettings>(input.xAxes.map((axis) => [axis.id, axis]));
    const ySettings = new Map<AxisId, CartesianAxisSettings>(input.yAxes.map((axis) => [axis.id, axis]));
    for (const item of input.items) {
        if (!xSettings.has(item.xAxisId)) xSettings.set(item.xAxisId, implicitXAxis(item.xAxisId));
        if (!ySettings.has(item.yAxisId)) ySettings.set(item.yAxisId, implicitYAxis(item.yAxisId));
    }
    const tooltipAxisType = input.layout === 'vertical' ? 'yAxis' : 'xAxis';
    const tooltipSettings =
        (tooltipAxisType === 'xAxis' ? xSettings : ySettings).get(input.tooltipAxisId) ??
        (tooltipAxisType === 'xAxis' ? implicitXAxis(input.tooltipAxisId) : implicitYAxis(input.tooltipAxisId));
    const stackGroups = new Map<string, Record<string, StackGroup>>();
    const numericalType = input.layout === 'horizontal' ? 'yAxis' : 'xAxis';
    for (const [id, axis] of numericalType === 'yAxis' ? ySettings : xSettings) {
        stackGroups.set(`${numericalType}:${id}`, computeStackGroups(input, axis, tooltipSettings));
    }
    const build = (settings: Map<AxisId, CartesianAxisSettings>, type: 'xAxis' | 'yAxis') => {
        const models = new Map<AxisId, AxisModel>();
        for (const [id, axis] of settings) {
            const position =
                positions.get(`${type}:${id}`) ??
                (type === 'xAxis' ? { x: offset.left, y: 0 } : { x: 0, y: offset.top });
            models.set(id, computeAxis(input, axis, offset, stackGroups.get(`${type}:${id}`), position));
        }
        return models;
    };
    const xAxes = build(xSettings, 'xAxis');
    const yAxes = build(ySettings, 'yAxis');
    const tooltipAxis =
        (tooltipAxisType === 'xAxis' ? xAxes : yAxes).get(input.tooltipAxisId) ??
        computeAxis(input, tooltipSettings, offset, undefined, { x: 0, y: 0 });
    return { offset, xAxes, yAxes, stackGroups, tooltipAxis, tooltipTicks: tooltipTicksOf(tooltipAxis) };
}

/**
 * ticks the tooltip snaps to (recharts' combineTicksOfTooltipAxis)
 */
function tooltipTicksOf(axis: AxisModel | undefined): TickItem[] | undefined {
    if (!axis?.scale) return undefined;
    const { scale, settings, categoricalDomain, duplicateDomain } = axis;
    const offset = settings.type === 'category' && scale.bandwidth ? scale.bandwidth() / 2 : 0;
    if (axis.isCategorical && categoricalDomain) return mapTicks(categoricalDomain, scale, offset);
    return mapTicks(scale.domain(), scale, offset, (entry) =>
        duplicateDomain ? duplicateDomain[entry as number] : entry,
    );
}

/**
 * define grid
 */
/**
 * grid line coordinates of an axis, plus the plot edges (recharts' default coordinates generators)
 */
export function gridCoordinates(
    model: CartesianModel,
    axis: AxisModel | undefined,
    chartWidth: number,
    chartHeight: number,
    syncWithTicks: boolean,
    horizontal: boolean,
): number[] {
    const { offset } = model;
    const min = horizontal ? offset.top : offset.left;
    const max = horizontal ? offset.top + offset.height : offset.left + offset.width;
    const ticks = axis
        ? getTicks({
              tick: axis.settings.tick,
              ticks: axis.axisTicks,
              viewBox: { x: 0, y: 0, width: chartWidth, height: chartHeight },
              minTickGap: axis.settings.minTickGap,
              orientation: axis.settings.orientation,
              interval: axis.settings.interval,
              tickFormatter: axis.settings.tickFormatter,
              unit: axis.settings.unit,
              angle: axis.settings.angle,
          })
        : [];
    const values = ticks.map((tick) => tick.coordinate);
    if (syncWithTicks) return values;
    if (!values.includes(min)) values.push(min);
    if (!values.includes(max)) values.push(max);
    return values;
}

/**
 * define bars
 */
interface BarPosition {
    offset: number;
    size: number;
}

/**
 * offset and size of every bar in a band (recharts' combineBarSizeList + getBarPositions)
 */
export function computeBarPosition(
    input: CartesianInput,
    model: CartesianModel,
    bar: GraphicalItemSettings,
): BarPosition | undefined {
    const horizontal = input.layout === 'horizontal';
    const categoricalAxis = horizontal ? model.xAxes.get(bar.xAxisId) : model.yAxes.get(bar.yAxisId);
    if (!categoricalAxis) return undefined;
    const bars = input.items.filter(
        (item) =>
            item.type === 'bar' &&
            !item.hide &&
            (horizontal ? item.xAxisId === bar.xAxisId : item.yAxisId === bar.yAxisId),
    );
    const totalSize = horizontal ? model.offset.width : model.offset.height;
    const sizeOf = (self: number | string | undefined) => {
        const size = self ?? input.barSize;
        return isNullish(size) ? undefined : getPercentValue(size, totalSize, 0);
    };
    const stackedGroups = new Map<string, GraphicalItemSettings[]>();
    for (const item of bars)
        if (item.stackId != null) stackedGroups.set(item.stackId, [...(stackedGroups.get(item.stackId) ?? []), item]);
    const sizeList = [
        ...[...stackedGroups].map(([stackId, group]) => ({
            stackId: stackId as string | undefined,
            dataKeys: group.map((b) => b.dataKey),
            barSize: sizeOf(group[0]?.barSize),
        })),
        ...bars
            .filter((b) => b.stackId == null)
            .map((b) => ({
                stackId: undefined,
                dataKeys: b.dataKey != null ? [b.dataKey] : [],
                barSize: sizeOf(b.barSize),
            })),
    ];
    const maxBarSize = isNullish(bar.maxBarSize) ? input.maxBarSize : bar.maxBarSize;
    const barBandSize = getBandSizeOfAxis(categoricalAxis.scale, categoricalAxis.itemTicks, true) ?? maxBarSize ?? 0;
    const bandSize = getBandSizeOfAxis(categoricalAxis.scale, categoricalAxis.itemTicks) ?? 0;
    const len = sizeList.length;
    if (len < 1) return undefined;
    const size = barBandSize !== bandSize ? barBandSize : bandSize;
    let realBarGap = getPercentValue(input.barGap, size, 0, true);
    let result: { stackId: string | undefined; dataKeys: unknown[]; position: BarPosition }[];
    if (isWellBehavedNumber(sizeList[0]?.barSize)) {
        let useFull = false;
        let fullBarSize = size / len;
        let sum = sizeList.reduce((total, entry) => total + (entry.barSize || 0), 0);
        sum += (len - 1) * realBarGap;
        if (sum >= size) {
            sum -= (len - 1) * realBarGap;
            realBarGap = 0;
        }
        if (sum >= size && fullBarSize > 0) {
            useFull = true;
            fullBarSize *= 0.9;
            sum = len * fullBarSize;
        }
        const start = ((size - sum) / 2) >> 0;
        let prev = { offset: start - realBarGap, size: 0 };
        result = sizeList.map((entry) => {
            const position = {
                offset: prev.offset + prev.size + realBarGap,
                size: useFull ? fullBarSize : (entry.barSize ?? 0),
            };
            prev = position;
            return { stackId: entry.stackId, dataKeys: entry.dataKeys, position };
        });
    } else {
        const offset = getPercentValue(input.barCategoryGap, size, 0, true);
        if (size - 2 * offset - (len - 1) * realBarGap <= 0) realBarGap = 0;
        let originalSize = (size - 2 * offset - (len - 1) * realBarGap) / len;
        if (originalSize > 1) originalSize >>= 0;
        const barSize = isWellBehavedNumber(maxBarSize) ? Math.min(originalSize, maxBarSize) : originalSize;
        result = sizeList.map((entry, i) => ({
            stackId: entry.stackId,
            dataKeys: entry.dataKeys,
            position: {
                offset: offset + (originalSize + realBarGap) * i + (originalSize - barSize) / 2,
                size: barSize,
            },
        }));
    }
    if (barBandSize !== bandSize)
        result = result.map((r) => ({
            ...r,
            position: { ...r.position, offset: r.position.offset - barBandSize / 2 },
        }));
    return result.find((p) => p.stackId === bar.stackId && bar.dataKey != null && p.dataKeys.includes(bar.dataKey))
        ?.position;
}

/**
 * stacked [start, end] pairs of one item, if it is stacked
 */
export function stackedDataOf(
    input: CartesianInput,
    model: CartesianModel,
    item: GraphicalItemSettings,
): number[][] | undefined {
    if (item.stackId == null) return undefined;
    const numericalType = input.layout === 'horizontal' ? 'yAxis' : 'xAxis';
    const groups = model.stackGroups.get(`${numericalType}:${numericalType === 'yAxis' ? item.yAxisId : item.xAxisId}`);
    return groups?.[item.stackId]?.stackedData.find((series) => series.key === item.id);
}

/**
 * category coordinate of a bar (recharts' getCateCoordinateOfBar)
 */
function cateCoordinateOfBar(
    axis: AxisModel,
    ticks: TickItem[],
    offset: number,
    bandSize: number,
    entry: unknown,
    index: number,
): number | null {
    if (axis.settings.type === 'category') return ticks[index] ? ticks[index].coordinate + offset : null;
    const value = getValueByDataKey(entry, axis.settings.dataKey, axis.scale!.domain()[index]);
    if (isNullish(value)) return null;
    const scaled = axis.scale!.map(value);
    return isNumber(scaled) ? scaled - bandSize / 2 + offset : null;
}

/**
 * value the bars grow from: 0 when the domain spans it (recharts' getBaseValueOfBar)
 */
function baseValueOfBar(axis: AxisModel): unknown {
    const domain = axis.scale!.domain() as number[];
    if (axis.settings.type === 'number') {
        const min = Math.min(domain[0], domain[1]);
        const max = Math.max(domain[0], domain[1]);
        if (min <= 0 && max >= 0) return 0;
        if (max < 0) return max;
        return min;
    }
    return domain[0];
}

/**
 * every bar of one <Bar> after layout (recharts' computeBarRectangles)
 */
export function computeBarRectangles(
    input: CartesianInput,
    model: CartesianModel,
    bar: GraphicalItemSettings,
    cells: Record<string, unknown>[],
): BarRectangleItem[] | undefined {
    const xAxis = model.xAxes.get(bar.xAxisId);
    const yAxis = model.yAxes.get(bar.yAxisId);
    const pos = computeBarPosition(input, model, bar);
    if (!xAxis?.scale || !yAxis?.scale || !xAxis.itemTicks || !yAxis.itemTicks || !pos) return undefined;
    const layout = input.layout;
    const horizontal = layout === 'horizontal';
    const categoricalAxis = horizontal ? xAxis : yAxis;
    const numericAxis = horizontal ? yAxis : xAxis;
    const bandSize = getBandSizeOfAxis(categoricalAxis.scale, categoricalAxis.itemTicks) ?? 0;
    const stackedData = stackedDataOf(input, model, bar);
    const displayedData = bar.data?.length ? bar.data : input.data;
    const stackedDomain = stackedData ? numericAxis.scale!.domain() : undefined;
    const baseValue = baseValueOfBar(numericAxis);
    const stackedBarStart = numericAxis.scale!.map(baseValue) ?? 0;
    const { offset } = model;
    const parentViewBox = { x: 0, y: 0, width: input.width, height: input.height };
    const result: BarRectangleItem[] = [];
    displayedData.forEach((entry, index) => {
        let value: any;
        if (stackedData) {
            const untruncated = stackedData[index];
            if (untruncated == null) return;
            value = truncateByDomain(untruncated, stackedDomain);
        } else {
            value = getValueByDataKey(entry, bar.dataKey);
            if (!Array.isArray(value)) value = [baseValue, value];
        }
        const minPointSize = bar.minPointSize;
        let x: number | null;
        let y: number | null;
        let width: number;
        let height: number;
        let background;
        if (horizontal) {
            const base = yAxis.scale!.map(value[0]);
            const current = yAxis.scale!.map(value[1]);
            if (base == null || current == null) return;
            x = cateCoordinateOfBar(xAxis, xAxis.itemTicks!, pos.offset, bandSize, entry, index);
            y = current ?? base;
            width = pos.size;
            const computed = base - current;
            height = Number.isNaN(computed) ? 0 : computed;
            background = { x: x ?? 0, y: offset.top, width, height: offset.height };
            if (Math.abs(minPointSize) > 0 && Math.abs(height) < Math.abs(minPointSize)) {
                const delta = mathSign(height || minPointSize) * (Math.abs(minPointSize) - Math.abs(height));
                y -= delta;
                height += delta;
            }
        } else {
            const base = xAxis.scale!.map(value[0]);
            const current = xAxis.scale!.map(value[1]);
            if (base == null || current == null) return;
            x = base;
            y = cateCoordinateOfBar(yAxis, yAxis.itemTicks!, pos.offset, bandSize, entry, index);
            width = current - base;
            height = pos.size;
            background = { x: offset.left, y: y ?? 0, width: offset.width, height };
            if (Math.abs(minPointSize) > 0 && Math.abs(width) < Math.abs(minPointSize)) {
                width += mathSign(width || minPointSize) * (Math.abs(minPointSize) - Math.abs(width));
            }
        }
        if (x == null || y == null || (!bar.hasCustomShape && (width === 0 || height === 0))) return;
        result.push({
            ...(entry as Record<string, unknown>),
            stackedBarStart,
            x,
            y,
            width,
            height,
            value: stackedData ? value : value[1],
            payload: entry,
            background,
            tooltipPosition: { x: x + width / 2, y: y + height / 2 },
            parentViewBox,
            originalDataIndex: index,
            ...cells[index],
        });
    });
    return result;
}

/**
 * define lines and areas
 */
/**
 * category coordinate of a point (recharts' getCateCoordinateOfLine)
 */
function cateCoordinateOfLine(
    axis: AxisModel,
    ticks: TickItem[],
    bandSize: number,
    entry: any,
    index: number,
): number | null {
    if (axis.settings.type === 'category') {
        const key = axis.settings.dataKey;
        if (
            !axis.settings.allowDuplicatedCategory &&
            key != null &&
            typeof key !== 'function' &&
            !isNullish(entry?.[key])
        ) {
            const matched = ticks.find((tick) => tick.value === entry[key]);
            if (matched) return matched.coordinate + bandSize / 2;
        }
        return ticks[index] ? ticks[index].coordinate + bandSize / 2 : null;
    }
    const scaled = axis.scale!.map(getValueByDataKey(entry, axis.settings.dataKey));
    return isNumber(scaled) ? scaled : null;
}

/**
 * the axes and band size a Line or Area is drawn against
 */
function curveAxes(input: CartesianInput, model: CartesianModel, item: GraphicalItemSettings) {
    const xAxis = model.xAxes.get(item.xAxisId);
    const yAxis = model.yAxes.get(item.yAxisId);
    if (!xAxis?.scale || !yAxis?.scale || !xAxis.itemTicks?.length || !yAxis.itemTicks?.length) return undefined;
    const categorical = isCategoricalAxis(input.layout, 'xAxis') ? xAxis : yAxis;
    const bandSize = getBandSizeOfAxis(categorical.scale, categorical.itemTicks, false) ?? 0;
    return { xAxis, yAxis, bandSize };
}

/**
 * points of a <Line> (recharts' computeLinePoints)
 */
export function computeLinePoints(
    input: CartesianInput,
    model: CartesianModel,
    item: GraphicalItemSettings,
): CurvePoint[] | undefined {
    const axes = curveAxes(input, model, item);
    if (!axes) return undefined;
    const { xAxis, yAxis, bandSize } = axes;
    const data = item.data?.length ? item.data : input.data;
    const points: CurvePoint[] = [];
    data.forEach((entry, index) => {
        const value = getValueByDataKey(entry, item.dataKey);
        if (input.layout === 'horizontal') {
            const y = isNullish(value) ? null : yAxis.scale!.map(value);
            points.push({
                x: cateCoordinateOfLine(xAxis, xAxis.itemTicks!, bandSize, entry, index),
                y: y ?? null,
                value,
                payload: entry,
            });
            return;
        }
        const x = isNullish(value) ? null : xAxis.scale!.map(value);
        const y = cateCoordinateOfLine(yAxis, yAxis.itemTicks!, bandSize, entry, index);
        if (x == null || y == null) return;
        points.push({ x, y, value, payload: entry });
    });
    return points;
}

/**
 * points and baseline of an <Area> (recharts' computeArea)
 */
export function computeArea(
    input: CartesianInput & { baseValue: number | 'dataMin' | 'dataMax' | undefined },
    model: CartesianModel,
    item: GraphicalItemSettings,
): { points: CurvePoint[]; baseLine: number | CurvePoint[]; isRange: boolean } | undefined {
    const axes = curveAxes(input, model, item);
    if (!axes) return undefined;
    const { xAxis, yAxis, bandSize } = axes;
    const horizontal = input.layout === 'horizontal';
    const numericAxis = horizontal ? yAxis : xAxis;
    const stackedData = stackedDataOf(input, model, item);
    const hasStack = !!stackedData?.length;
    const itemBase = item.baseValue ?? input.baseValue;
    let baseValue: unknown;
    if (isNumber(itemBase)) baseValue = itemBase;
    else {
        const domain = numericAxis.scale!.domain() as number[];
        if (numericAxis.settings.type === 'number') {
            const max = Math.max(domain[0], domain[1]);
            const min = Math.min(domain[0], domain[1]);
            baseValue = itemBase === 'dataMin' ? min : itemBase === 'dataMax' ? max : max < 0 ? max : Math.max(min, 0);
        } else baseValue = itemBase === 'dataMax' ? domain[1] : domain[0];
    }
    let isRange = false;
    const data = item.data?.length ? item.data : input.data;
    const points: CurvePoint[] = data.map((entry, index) => {
        let valueAsArray: any;
        if (hasStack) valueAsArray = stackedData![index];
        else {
            const raw = getValueByDataKey(entry, item.dataKey);
            if (!Array.isArray(raw)) valueAsArray = [baseValue, raw];
            else {
                valueAsArray = raw;
                isRange = true;
            }
        }
        const value1 = valueAsArray?.[1] ?? null;
        const isBreakPoint =
            value1 == null || (hasStack && !item.connectNulls && getValueByDataKey(entry, item.dataKey) == null);
        if (horizontal) {
            return {
                x: cateCoordinateOfLine(xAxis, xAxis.itemTicks!, bandSize, entry, index),
                y: isBreakPoint ? null : (yAxis.scale!.map(value1) ?? null),
                value: valueAsArray,
                payload: entry,
            };
        }
        return {
            x: isBreakPoint ? null : (xAxis.scale!.map(value1) ?? null),
            y: cateCoordinateOfLine(yAxis, yAxis.itemTicks!, bandSize, entry, index),
            value: valueAsArray,
            payload: entry,
        };
    });
    let baseLine: number | CurvePoint[];
    if (hasStack || isRange) {
        baseLine = points.map((entry) => {
            const x = Array.isArray(entry.value) ? entry.value[0] : null;
            if (horizontal)
                return {
                    x: entry.x,
                    y: x != null && entry.y != null ? (yAxis.scale!.map(x) ?? null) : null,
                    value: undefined,
                    payload: entry.payload,
                };
            return {
                x: x != null ? (xAxis.scale!.map(x) ?? null) : null,
                y: entry.y,
                value: undefined,
                payload: entry.payload,
            };
        });
    } else {
        baseLine = (horizontal ? yAxis.scale!.map(baseValue) : xAxis.scale!.map(baseValue)) ?? 0;
    }
    return { points, baseLine, isRange };
}
