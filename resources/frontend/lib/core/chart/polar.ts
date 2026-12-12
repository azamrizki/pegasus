/**
 * define import
 */
import type {
    AxisDomain,
    AxisId,
    ChartLayout,
    ChartName,
    ChartOffset,
    ChartProps,
    ChartScale,
    Coordinate,
    DataKey,
    GraphicalItemSettings,
    LegendSettings,
    Margin,
    PolarViewBox,
    ScaleType,
    StackOffset,
    TextAnchor,
    TickItem,
    VerticalAnchor,
} from '@/frontend/types/components/core/chart';

import {
    createD3Scale,
    getBandSizeOfAxis,
    getNiceTickValues,
    getPercentValue,
    getStackedData,
    getTickValuesFixedDomain,
    getValueByDataKey,
    hasDuplicate,
    isCategoricalAxis,
    isNullish,
    isNumber,
    isNumOrStr,
    isWellBehavedNumber,
    mathSign,
    polarToCartesian,
    round,
    sortBy,
    toChartScale,
    toSvgAttributes,
    truncateByDomain,
} from './util';

/**
 * define types
 *
 * The polar side of the chart model: recharts 3.8's polarAxis / polarOptions slices and the selectors that
 * turn them into a view box, angle and radius scales, ticks, pie sectors, radar points and radial bars.
 */
export type PolarAxisType = 'angleAxis' | 'radiusAxis';

/** cx / cy / radii / angles of a PieChart, RadarChart or RadialBarChart (recharts' polarOptions) */
export interface PolarOptions {
    cx: number | string;
    cy: number | string;
    startAngle: number;
    endAngle: number;
    innerRadius: number | string;
    outerRadius: number | string;
}

/** settings a PolarAngleAxis / PolarRadiusAxis reports to the chart (recharts' polarAxis slice) */
export interface PolarAxisSettings {
    id: AxisId;
    axisType: PolarAxisType;
    allowDataOverflow: boolean;
    allowDecimals: boolean;
    allowDuplicatedCategory: boolean;
    dataKey: DataKey | undefined;
    domain: AxisDomain | undefined;
    includeHidden: boolean;
    name: string | undefined;
    reversed: boolean;
    scale: ScaleType;
    tickCount: number | undefined;
    ticks: unknown[] | undefined;
    /** 'auto' resolves to 'category' on the layout's categorical axis, else 'number' */
    type: 'number' | 'category' | 'auto';
    niceTicks: 'auto' | 'none' | 'adaptive' | 'snap125';
}

/** a polar axis after domain, range and scale are known */
export interface PolarAxisModel {
    settings: PolarAxisSettings & { type: 'number' | 'category' };
    realScaleType: string | undefined;
    domain: unknown[] | undefined;
    range: [number, number];
    scale: ChartScale | undefined;
    niceTicks: number[] | undefined;
    categoricalDomain: unknown[] | undefined;
    duplicateDomain: unknown[] | undefined;
    /** ticks the axis and the grid draw (recharts' combineAxisTicks) */
    axisTicks: TickItem[] | undefined;
    /** ticks graphical items are placed against (recharts' combineGraphicalItemTicks) */
    itemTicks: TickItem[] | undefined;
}

export interface PolarInput {
    chartName: ChartName;
    layout: ChartLayout;
    data: unknown[];
    width: number;
    height: number;
    offset: ChartOffset;
    options: PolarOptions;
    angleAxes: PolarAxisSettings[];
    radiusAxes: PolarAxisSettings[];
    items: GraphicalItemSettings[];
    barCategoryGap: number | string;
    barGap: number | string;
    barSize: number | string | undefined;
    maxBarSize: number | undefined;
    stackOffset: StackOffset;
    reverseStackOrder: boolean;
    tooltipAxisId: AxisId;
}

export interface PolarModel {
    viewBox: PolarViewBox;
    maxRadius: number;
    angleAxes: Map<AxisId, PolarAxisModel>;
    radiusAxes: Map<AxisId, PolarAxisModel>;
    tooltipAxisType: PolarAxisType;
    tooltipAxis: PolarAxisModel | undefined;
    /** unreversed range of the tooltip axis */
    tooltipRange: [number, number];
    tooltipTicks: TickItem[] | undefined;
}

/** an active polar coordinate: the pointer's sector box, angle, radius and point */
export interface PolarCoordinate extends Coordinate, PolarViewBox {
    angle: number;
    radius: number;
}

/** one pie sector after layout, as recharts hands it to `shape`, `activeShape` and `label` */
export interface PieSectorItem extends PolarViewBox {
    [key: string]: unknown;
    percent: number;
    cornerRadius: number | undefined;
    name: any;
    value: any;
    payload: any;
    dataKey: DataKey;
    midAngle: number;
    middleRadius: number;
    paddingAngle: number;
    maxRadius: number;
    fill?: string;
    stroke?: string;
    tooltipPosition: Coordinate;
    tooltipPayload: Record<string, unknown>[];
}

/** one radar vertex */
export interface RadarPoint {
    x: number;
    y: number;
    cx: number;
    cy: number;
    radius: number;
    angle: number;
    name: unknown;
    value: any;
    payload: any;
}

/** one radial bar after layout */
export interface RadialBarSectorItem {
    [key: string]: unknown;
    cx: number;
    cy: number;
    innerRadius: number;
    outerRadius: number;
    startAngle: number;
    endAngle: number;
    value: any;
    payload: any;
    background?: PolarViewBox;
}

/**
 * define variable
 */
const implicitAngleAxis: Omit<PolarAxisSettings, 'type'> = {
    id: 0,
    axisType: 'angleAxis',
    allowDataOverflow: false,
    allowDecimals: false,
    allowDuplicatedCategory: false,
    dataKey: undefined,
    domain: undefined,
    includeHidden: false,
    name: undefined,
    reversed: false,
    scale: 'auto',
    tickCount: undefined,
    ticks: undefined,
    niceTicks: 'auto',
};

const implicitRadiusAxis: Omit<PolarAxisSettings, 'type'> = {
    id: 0,
    axisType: 'radiusAxis',
    allowDataOverflow: false,
    allowDecimals: false,
    allowDuplicatedCategory: true,
    dataKey: undefined,
    domain: undefined,
    includeHidden: false,
    name: undefined,
    reversed: false,
    scale: 'auto',
    tickCount: 5,
    ticks: undefined,
    niceTicks: 'auto',
};

const MIN_VALUE_REG = /^dataMin[\s]*-[\s]*([0-9]+([.]{1}[0-9]+){0,1})$/;
const MAX_VALUE_REG = /^dataMax[\s]*\+[\s]*([0-9]+([.]{1}[0-9]+){0,1})$/;

/**
 * define helpers
 */
/**
 * template tag that rounds every number to 4 decimals (recharts' roundTemplateLiteral)
 */
function rt(strings: TemplateStringsArray, ...values: (number | string)[]): string {
    return strings.reduce((result, part, i) => {
        if (i === 0) return part;
        const value = values[i - 1];
        return result + (typeof value === 'string' ? value : round(value)) + part;
    }, '');
}

/**
 * [min, max] when the value is a well-formed number pair
 */
function isWellFormedNumberDomain(value: unknown): value is [number, number] {
    return Array.isArray(value) && value.length === 2 && isWellBehavedNumber(value[0]) && isWellBehavedNumber(value[1]);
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
function getDomainDefinition(axis: PolarAxisSettings): AxisDomain {
    if (axis.domain != null) return axis.domain;
    if (axis.ticks != null) {
        if (axis.type === 'number') {
            const values = axis.ticks.map(makeNumber).filter((v): v is number => v != null);
            return [Math.min(...values), Math.max(...values)];
        }
        if (axis.type === 'category') return axis.ticks.map(String);
    }
    return [0, 'auto'];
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
 * ticks placed by the scale, dropping values the scale can't place
 */
function mapTicks(
    values: unknown[],
    scale: ChartScale,
    offset: number,
    valueOf?: (entry: unknown) => unknown,
    scaleContent?: (entry: unknown) => unknown,
): TickItem[] {
    const result: TickItem[] = [];
    values.forEach((entry, index) => {
        const scaled = scale.map(scaleContent ? scaleContent(entry) : entry);
        if (!isWellBehavedNumber(scaled)) return;
        result.push({ coordinate: scaled + offset, value: valueOf ? valueOf(entry) : entry, index, offset });
    });
    return result;
}

/**
 * define view box
 */
/**
 * half the shorter side of the plot area (recharts' getMaxRadius)
 */
export function getMaxRadius(width: number, height: number, offset?: Margin): number {
    return (
        Math.min(
            Math.abs(width - (offset?.left || 0) - (offset?.right || 0)),
            Math.abs(height - (offset?.top || 0) - (offset?.bottom || 0)),
        ) / 2
    );
}

/**
 * plot area of a polar chart: the margins plus the legend box (recharts' selectChartOffsetInternal)
 */
export function computePolarOffset(
    margin: Required<Margin>,
    width: number,
    height: number,
    legend: LegendSettings | null,
    legendSize: { width: number; height: number },
): ChartOffset {
    const offset = { ...margin };
    if (legend && (legendSize.width || legendSize.height)) {
        const { align, verticalAlign, layout } = legend;
        if ((layout === 'vertical' || (layout === 'horizontal' && verticalAlign === 'middle')) && align !== 'center') {
            offset[align] += legendSize.width || 0;
        } else if (
            (layout === 'horizontal' || (layout === 'vertical' && align === 'center')) &&
            verticalAlign !== 'middle'
        ) {
            offset[verticalAlign] += legendSize.height || 0;
        }
    }
    return {
        ...offset,
        brushBottom: margin.bottom,
        width: Math.max(width - offset.left - offset.right, 0),
        height: Math.max(height - offset.top - offset.bottom, 0),
    };
}

/**
 * define axis model
 */
/**
 * explicit or implicit axis settings with the type resolved for the layout
 */
function resolveAxis(
    layout: ChartLayout,
    axisType: PolarAxisType,
    id: AxisId,
    registered: PolarAxisSettings[],
): PolarAxisSettings & { type: 'number' | 'category' } {
    const found = registered.find((axis) => axis.id === id);
    const base = found ?? { ...(axisType === 'angleAxis' ? implicitAngleAxis : implicitRadiusAxis), id, type: 'auto' };
    const type = base.type === 'auto' ? (isCategoricalAxis(layout, axisType) ? 'category' : 'number') : base.type;
    return { ...base, type };
}

/**
 * domain, scale and ticks of one polar axis (recharts' polar axis selectors)
 */
function computePolarAxis(
    input: PolarInput,
    axis: PolarAxisSettings & { type: 'number' | 'category' },
    range: [number, number],
): PolarAxisModel {
    const { layout } = input;
    const axisType = axis.axisType;
    const items = input.items
        .filter((item) => (axisType === 'angleAxis' ? item.angleAxisId : item.radiusAxisId) === axis.id)
        .filter((item) => axis.includeHidden || !item.hide);
    const itemData = items.map((item) => item.data).filter(Boolean) as unknown[][];
    const data = itemData.length ? itemData.flat(1) : input.data;
    const applied =
        axis.dataKey != null
            ? data.map((entry) => getValueByDataKey(entry, axis.dataKey))
            : items.length
              ? items.flatMap((item) => data.map((entry) => getValueByDataKey(entry, item.dataKey)))
              : data;
    const isCategorical = isCategoricalAxis(layout, axisType);

    /** domain */
    let domain: unknown[] | undefined;
    if (isCategorical && axis.dataKey == null) {
        domain = data.map((_, i) => i);
    } else if (axis.type === 'category') {
        const categorical = applied.filter((value) => isNumOrStr(value) || value instanceof Date);
        if (isCategorical && (axis.dataKey == null || (axis.allowDuplicatedCategory && hasDuplicate(categorical))))
            domain = applied.map((_, i) => i);
        else if (axis.allowDuplicatedCategory) domain = categorical;
        else domain = Array.from(new Set(categorical));
    } else if (input.stackOffset === 'expand') {
        domain = [0, 1];
    } else {
        let lower: number | undefined;
        let upper: number | undefined;
        const add = (value: unknown) => {
            const d = makeDomain(value);
            if (!d) return;
            lower = lower == null ? d[0] : Math.min(lower, d[0]);
            upper = upper == null ? d[1] : Math.max(upper, d[1]);
        };
        for (const entry of data) for (const item of items) add(getValueByDataKey(entry, axis.dataKey ?? item.dataKey));
        if (axis.dataKey != null) for (const entry of data) add(getValueByDataKey(entry, axis.dataKey));
        const dataDomain =
            isWellBehavedNumber(lower) && isWellBehavedNumber(upper) ? ([lower, upper] as [number, number]) : undefined;
        domain = parseNumericalUserDomain(getDomainDefinition(axis), dataDomain, axis.allowDataOverflow);
    }
    if (!data.length && !(axis.type === 'number' && !isCategorical && isWellFormedNumberDomain(domain)))
        domain = undefined;

    /** scale type and nice ticks */
    let realScaleType: string | undefined;
    if (axis.scale === 'auto') realScaleType = axis.type === 'category' ? 'band' : 'linear';
    else realScaleType = axis.scale;
    let niceTicks: number[] | undefined;
    if (axis.niceTicks !== 'none' && isWellFormedNumberDomain(domain) && axis.tickCount) {
        const definition = getDomainDefinition(axis);
        const hasAuto = Array.isArray(definition) && (definition[0] === 'auto' || definition[1] === 'auto');
        if (axis.niceTicks === 'snap125' || axis.niceTicks === 'adaptive') {
            if (hasAuto) niceTicks = getNiceTickValues(domain, axis.tickCount, axis.allowDecimals, axis.niceTicks);
            else if (axis.type === 'number')
                niceTicks = getTickValuesFixedDomain(domain, axis.tickCount, axis.allowDecimals, axis.niceTicks);
        } else if (realScaleType === 'linear') {
            if (hasAuto) niceTicks = getNiceTickValues(domain, axis.tickCount, axis.allowDecimals, 'adaptive');
            else if (axis.type === 'number')
                niceTicks = getTickValuesFixedDomain(domain, axis.tickCount, axis.allowDecimals, 'adaptive');
        }
    }
    let scaleDomain = domain;
    if (axisType !== 'angleAxis' && axis.type === 'number' && isWellFormedNumberDomain(domain) && niceTicks?.length) {
        scaleDomain = [
            Math.min(domain[0], niceTicks[0] ?? 0),
            Math.max(domain[1], niceTicks[niceTicks.length - 1] ?? 0),
        ];
    }
    if (realScaleType === 'linear' && scaleDomain && !isWellFormedNumberDomain(scaleDomain)) {
        const numbers = scaleDomain.filter(isWellBehavedNumber);
        scaleDomain = numbers.length ? [Math.min(...numbers), Math.max(...numbers)] : undefined;
    }

    /** scale */
    const rangeWithReverse: [number, number] = axis.reversed ? [range[1], range[0]] : range;
    const scale = scaleDomain ? toChartScale(createD3Scale(realScaleType, scaleDomain, rangeWithReverse)) : undefined;
    const categoricalDomain =
        axis.dataKey != null && isCategorical && (axis.type === 'number' || axis.scale !== 'auto')
            ? applied
            : undefined;
    const duplicateDomain =
        axis.dataKey &&
        isCategorical &&
        axis.type === 'category' &&
        axis.allowDuplicatedCategory &&
        hasDuplicate(applied)
            ? applied
            : undefined;

    /** ticks */
    let axisTicks: TickItem[] | undefined;
    let itemTicks: TickItem[] | undefined;
    if (scale) {
        const fromDomain = (offset: number) =>
            mapTicks(scale.domain(), scale, offset, (entry) =>
                duplicateDomain ? duplicateDomain[entry as number] : entry,
            );
        let offset = axis.type === 'category' && scale.bandwidth ? scale.bandwidth() / 2 : 0;
        if (axisType === 'angleAxis') offset = mathSign(rangeWithReverse[0] - rangeWithReverse[1]) * 2 * offset;
        const userTicks = axis.ticks ?? niceTicks;
        if (userTicks) {
            axisTicks = mapTicks(userTicks, scale, offset, undefined, (entry) =>
                duplicateDomain ? duplicateDomain.indexOf(entry) : entry,
            );
        } else if (isCategorical && categoricalDomain) axisTicks = mapTicks(categoricalDomain, scale, offset);
        else if (scale.ticks) axisTicks = mapTicks(scale.ticks(axis.tickCount), scale, offset);
        else axisTicks = fromDomain(offset);
        if (rangeWithReverse[0] !== rangeWithReverse[1]) {
            if (isCategorical && categoricalDomain) itemTicks = mapTicks(categoricalDomain, scale, 0);
            else if (scale.ticks) itemTicks = mapTicks(scale.ticks(axis.tickCount), scale, 0);
            else itemTicks = fromDomain(0);
        }
    }
    return {
        settings: axis,
        realScaleType,
        domain: scaleDomain,
        range: rangeWithReverse,
        scale,
        niceTicks,
        categoricalDomain,
        duplicateDomain,
        axisTicks,
        itemTicks,
    };
}

/**
 * ticks the tooltip snaps to (recharts' combineTicksOfTooltipAxis): no user or nice ticks, unreversed range
 */
function tooltipTicksOf(axis: PolarAxisModel | undefined, range: [number, number]): TickItem[] | undefined {
    if (!axis?.scale) return undefined;
    const { scale, settings, categoricalDomain, duplicateDomain } = axis;
    let offset = settings.type === 'category' && scale.bandwidth ? scale.bandwidth() / 2 : 0;
    if (settings.axisType === 'angleAxis') offset = mathSign(range[0] - range[1]) * 2 * offset;
    if (categoricalDomain) return mapTicks(categoricalDomain, scale, offset);
    return mapTicks(scale.domain(), scale, offset, (entry) =>
        duplicateDomain ? duplicateDomain[entry as number] : entry,
    );
}

/**
 * define model
 */
export function computePolar(input: PolarInput): PolarModel {
    const { layout, options, width, height, offset } = input;
    const maxRadius = getMaxRadius(width, height, offset);
    const innerRadius = getPercentValue(options.innerRadius, maxRadius, 0);
    const outerRadius = getPercentValue(options.outerRadius, maxRadius, maxRadius * 0.8);
    const viewBox: PolarViewBox = {
        cx: getPercentValue(options.cx, width, width / 2),
        cy: getPercentValue(options.cy, height, height / 2),
        innerRadius,
        outerRadius,
        startAngle: options.startAngle,
        endAngle: options.endAngle,
        clockWise: false,
    };
    const angleRange: [number, number] = [options.startAngle, options.endAngle];
    const radiusRange: [number, number] = [innerRadius, outerRadius];
    const angleIds = new Set<AxisId>([0, ...input.angleAxes.map((axis) => axis.id)]);
    const radiusIds = new Set<AxisId>([0, ...input.radiusAxes.map((axis) => axis.id)]);
    for (const item of input.items) {
        if (item.angleAxisId != null) angleIds.add(item.angleAxisId);
        if (item.radiusAxisId != null) radiusIds.add(item.radiusAxisId);
    }
    const angleAxes = new Map<AxisId, PolarAxisModel>();
    for (const id of angleIds)
        angleAxes.set(id, computePolarAxis(input, resolveAxis(layout, 'angleAxis', id, input.angleAxes), angleRange));
    const radiusAxes = new Map<AxisId, PolarAxisModel>();
    for (const id of radiusIds)
        radiusAxes.set(
            id,
            computePolarAxis(input, resolveAxis(layout, 'radiusAxis', id, input.radiusAxes), radiusRange),
        );
    const tooltipAxisType: PolarAxisType = layout === 'centric' ? 'angleAxis' : 'radiusAxis';
    const tooltipAxis = (tooltipAxisType === 'angleAxis' ? angleAxes : radiusAxes).get(input.tooltipAxisId);
    const tooltipRange = tooltipAxisType === 'angleAxis' ? angleRange : radiusRange;
    return {
        viewBox,
        maxRadius,
        angleAxes,
        radiusAxes,
        tooltipAxisType,
        tooltipAxis,
        tooltipRange,
        tooltipTicks: tooltipTicksOf(tooltipAxis, tooltipRange),
    };
}

/**
 * define tooltip
 */
/**
 * distance and angle (degrees, counter-clockwise from 3 o'clock) of a point around the center
 */
function angleOfPoint(x: number, y: number, cx: number, cy: number): { radius: number; angle: number } {
    const radius = Math.sqrt((x - cx) ** 2 + (y - cy) ** 2);
    if (radius <= 0) return { radius, angle: 0 };
    let angleInRadian = Math.acos((x - cx) / radius);
    if (y > cy) angleInRadian = 2 * Math.PI - angleInRadian;
    return { radius, angle: (angleInRadian * 180) / Math.PI };
}

/**
 * the sector's angles moved into the first positive turn
 */
function formatAngleOfSector(
    startAngle: number,
    endAngle: number,
): { startAngle: number; endAngle: number; min: number } {
    const min = Math.min(Math.floor(startAngle / 360), Math.floor(endAngle / 360));
    return { startAngle: startAngle - min * 360, endAngle: endAngle - min * 360, min };
}

/**
 * the pointer's radius and angle when it is inside the sector (recharts' inRangeOfSector)
 */
export function inRangeOfSector(
    point: { relativeX: number; relativeY: number },
    viewBox: PolarViewBox,
): (PolarViewBox & { radius: number; angle: number }) | null {
    const { radius, angle } = angleOfPoint(point.relativeX, point.relativeY, viewBox.cx, viewBox.cy);
    if (radius < viewBox.innerRadius || radius > viewBox.outerRadius || radius === 0) return null;
    const { startAngle, endAngle, min } = formatAngleOfSector(viewBox.startAngle, viewBox.endAngle);
    let formatAngle = angle;
    let inRange: boolean;
    if (startAngle <= endAngle) {
        while (formatAngle > endAngle) formatAngle -= 360;
        while (formatAngle < startAngle) formatAngle += 360;
        inRange = formatAngle >= startAngle && formatAngle <= endAngle;
    } else {
        while (formatAngle > startAngle) formatAngle -= 360;
        while (formatAngle < endAngle) formatAngle += 360;
        inRange = formatAngle >= endAngle && formatAngle <= startAngle;
    }
    return inRange ? { ...viewBox, radius, angle: formatAngle + min * 360 } : null;
}

/**
 * index of the tick closest to `coordinate`, wrapping around a full circle (recharts' calculateActiveTickIndex)
 */
export function calculateActiveTickIndex(
    coordinate: number,
    ticks: TickItem[],
    unsortedTicks: TickItem[],
    axisType: PolarAxisType,
    range: [number, number],
): number {
    const len = ticks.length;
    if (len <= 1) return 0;
    if (axisType === 'angleAxis' && Math.abs(Math.abs(range[1] - range[0]) - 360) <= 1e-6) {
        for (let i = 0; i < len; i++) {
            const before = i > 0 ? unsortedTicks[i - 1]?.coordinate : unsortedTicks[len - 1]?.coordinate;
            const cur = unsortedTicks[i]?.coordinate;
            const after = i >= len - 1 ? unsortedTicks[0]?.coordinate : unsortedTicks[i + 1]?.coordinate;
            if (before == null || cur == null || after == null) continue;
            if (mathSign(cur - before) !== mathSign(after - cur)) {
                const diffInterval: number[] = [];
                let sameDirectionCoord: number;
                if (mathSign(after - cur) === mathSign(range[1] - range[0])) {
                    sameDirectionCoord = after;
                    const curInRange = cur + range[1] - range[0];
                    diffInterval[0] = Math.min(curInRange, (curInRange + before) / 2);
                    diffInterval[1] = Math.max(curInRange, (curInRange + before) / 2);
                } else {
                    sameDirectionCoord = before;
                    const afterInRange = after + range[1] - range[0];
                    diffInterval[0] = Math.min(cur, (afterInRange + cur) / 2);
                    diffInterval[1] = Math.max(cur, (afterInRange + cur) / 2);
                }
                const sameInterval = [
                    Math.min(cur, (sameDirectionCoord + cur) / 2),
                    Math.max(cur, (sameDirectionCoord + cur) / 2),
                ];
                if (
                    (coordinate > sameInterval[0] && coordinate <= sameInterval[1]) ||
                    (coordinate >= diffInterval[0] && coordinate <= diffInterval[1])
                )
                    return unsortedTicks[i].index;
            } else {
                const minValue = Math.min(before, after);
                const maxValue = Math.max(before, after);
                if (coordinate > (minValue + cur) / 2 && coordinate <= (maxValue + cur) / 2)
                    return unsortedTicks[i].index;
            }
        }
        return -1;
    }
    for (let i = 0; i < len; i++) {
        const curr = ticks[i];
        const next = ticks[i + 1];
        const prev = ticks[i - 1];
        if (i === 0 && next != null && coordinate <= (curr.coordinate + next.coordinate) / 2) return curr.index;
        if (i === len - 1 && prev != null && coordinate > (curr.coordinate + prev.coordinate) / 2) return curr.index;
        if (
            i > 0 &&
            i < len - 1 &&
            prev != null &&
            next != null &&
            coordinate > (curr.coordinate + prev.coordinate) / 2 &&
            coordinate <= (curr.coordinate + next.coordinate) / 2
        )
            return curr.index;
    }
    return -1;
}

/**
 * active index and coordinate under the pointer in a polar chart (recharts' combineActivePolarProps)
 */
export function activePolarProps(
    model: PolarModel,
    layout: ChartLayout,
    pointer: { relativeX: number; relativeY: number },
): { activeIndex: string; activeCoordinate: PolarCoordinate } | undefined {
    const ticks = model.tooltipTicks;
    if (!ticks || !model.tooltipAxis) return undefined;
    const rangeObj = inRangeOfSector(pointer, model.viewBox);
    if (!rangeObj) return undefined;
    const position = layout === 'centric' ? rangeObj.angle : rangeObj.radius;
    const ordered = sortBy(ticks, (tick) => tick.coordinate);
    const index = calculateActiveTickIndex(position, ordered, ticks, model.tooltipAxisType, model.tooltipRange);
    const entry = ticks.find((tick) => tick.index === index);
    let activeCoordinate: PolarCoordinate;
    if (!entry) {
        activeCoordinate = {
            angle: 0,
            clockWise: false,
            cx: 0,
            cy: 0,
            endAngle: 0,
            innerRadius: 0,
            outerRadius: 0,
            radius: 0,
            startAngle: 0,
            x: 0,
            y: 0,
        };
    } else if (layout === 'centric') {
        const point = polarToCartesian(rangeObj.cx, rangeObj.cy, rangeObj.radius, entry.coordinate);
        activeCoordinate = { ...rangeObj, ...point, angle: entry.coordinate, radius: rangeObj.radius };
    } else {
        const point = polarToCartesian(rangeObj.cx, rangeObj.cy, entry.coordinate, rangeObj.angle);
        activeCoordinate = { ...rangeObj, ...point, angle: rangeObj.angle, radius: entry.coordinate };
    }
    return { activeIndex: String(index), activeCoordinate };
}

/**
 * define shapes
 */
/**
 * signed angle of a sector, short of a full turn so start and end points differ
 */
function sectorDeltaAngle(startAngle: number, endAngle: number): number {
    return mathSign(endAngle - startAngle) * Math.min(Math.abs(endAngle - startAngle), 359.999);
}

/**
 * corner circle tangent to an arc and a radius line (recharts' getTangentCircle)
 */
function tangentCircle(
    cx: number,
    cy: number,
    radius: number,
    angle: number,
    sign: number,
    cornerRadius: number,
    cornerIsExternal: boolean,
    isExternal = false,
) {
    const RADIAN = Math.PI / 180;
    const centerRadius = cornerRadius * (isExternal ? 1 : -1) + radius;
    const theta = Math.asin(cornerRadius / centerRadius) / RADIAN;
    const centerAngle = cornerIsExternal ? angle : angle + sign * theta;
    const circleTangency = polarToCartesian(cx, cy, radius, centerAngle);
    const lineTangencyAngle = cornerIsExternal ? angle - sign * theta : angle;
    const lineTangency = polarToCartesian(cx, cy, centerRadius * Math.cos(theta * RADIAN), lineTangencyAngle);
    return { circleTangency, lineTangency, theta };
}

/**
 * svg path of a sector without rounded corners (recharts' getSectorPath)
 */
function plainSectorPath(
    cx: number,
    cy: number,
    innerRadius: number,
    outerRadius: number,
    startAngle: number,
    endAngle: number,
): string {
    const angle = sectorDeltaAngle(startAngle, endAngle);
    const tempEndAngle = startAngle + angle;
    const outerStart = polarToCartesian(cx, cy, outerRadius, startAngle);
    const outerEnd = polarToCartesian(cx, cy, outerRadius, tempEndAngle);
    let path = rt`M ${outerStart.x},${outerStart.y}
    A ${outerRadius},${outerRadius},0,
    ${+(Math.abs(angle) > 180)},${+(startAngle > tempEndAngle)},
    ${outerEnd.x},${outerEnd.y}
  `;
    if (innerRadius > 0) {
        const innerStart = polarToCartesian(cx, cy, innerRadius, startAngle);
        const innerEnd = polarToCartesian(cx, cy, innerRadius, tempEndAngle);
        path += rt`L ${innerEnd.x},${innerEnd.y}
            A ${innerRadius},${innerRadius},0,
            ${+(Math.abs(angle) > 180)},${+(startAngle <= tempEndAngle)},
            ${innerStart.x},${innerStart.y} Z`;
    } else {
        path += rt`L ${cx},${cy} Z`;
    }
    return path;
}

/**
 * svg path of a sector with rounded corners (recharts' getSectorWithCorner)
 */
function cornerSectorPath(
    cx: number,
    cy: number,
    innerRadius: number,
    outerRadius: number,
    cornerRadius: number,
    forceCornerRadius: boolean,
    cornerIsExternal: boolean,
    startAngle: number,
    endAngle: number,
): string {
    const sign = mathSign(endAngle - startAngle);
    const so = tangentCircle(cx, cy, outerRadius, startAngle, sign, cornerRadius, cornerIsExternal);
    const eo = tangentCircle(cx, cy, outerRadius, endAngle, -sign, cornerRadius, cornerIsExternal);
    const outerArcAngle = cornerIsExternal
        ? Math.abs(startAngle - endAngle)
        : Math.abs(startAngle - endAngle) - so.theta - eo.theta;
    if (outerArcAngle < 0) {
        if (forceCornerRadius) {
            return rt`M ${so.lineTangency.x},${so.lineTangency.y}
        a${cornerRadius},${cornerRadius},0,0,1,${cornerRadius * 2},0
        a${cornerRadius},${cornerRadius},0,0,1,${-cornerRadius * 2},0
      `;
        }
        return plainSectorPath(cx, cy, innerRadius, outerRadius, startAngle, endAngle);
    }
    let path = rt`M ${so.lineTangency.x},${so.lineTangency.y}
    A${cornerRadius},${cornerRadius},0,0,${+(sign < 0)},${so.circleTangency.x},${so.circleTangency.y}
    A${outerRadius},${outerRadius},0,${+(outerArcAngle > 180)},${+(sign < 0)},${eo.circleTangency.x},${eo.circleTangency.y}
    A${cornerRadius},${cornerRadius},0,0,${+(sign < 0)},${eo.lineTangency.x},${eo.lineTangency.y}
  `;
    if (innerRadius > 0) {
        const si = tangentCircle(cx, cy, innerRadius, startAngle, sign, cornerRadius, cornerIsExternal, true);
        const ei = tangentCircle(cx, cy, innerRadius, endAngle, -sign, cornerRadius, cornerIsExternal, true);
        const innerArcAngle = cornerIsExternal
            ? Math.abs(startAngle - endAngle)
            : Math.abs(startAngle - endAngle) - si.theta - ei.theta;
        if (innerArcAngle < 0 && cornerRadius === 0) return `${path}L${cx},${cy}Z`;
        path += rt`L${ei.lineTangency.x},${ei.lineTangency.y}
      A${cornerRadius},${cornerRadius},0,0,${+(sign < 0)},${ei.circleTangency.x},${ei.circleTangency.y}
      A${innerRadius},${innerRadius},0,${+(innerArcAngle > 180)},${+(sign > 0)},${si.circleTangency.x},${si.circleTangency.y}
      A${cornerRadius},${cornerRadius},0,0,${+(sign < 0)},${si.lineTangency.x},${si.lineTangency.y}Z`;
    } else {
        path += rt`L${cx},${cy}Z`;
    }
    return path;
}

/**
 * svg path of a sector, or undefined when there is nothing to draw (recharts' Sector)
 */
export function getSectorPath(options: {
    cx?: number;
    cy?: number;
    innerRadius?: number;
    outerRadius?: number;
    startAngle?: number;
    endAngle?: number;
    cornerRadius?: number | string;
    forceCornerRadius?: boolean;
    cornerIsExternal?: boolean;
}): string | undefined {
    const {
        cx = 0,
        cy = 0,
        innerRadius = 0,
        outerRadius = 0,
        startAngle = 0,
        endAngle = 0,
        cornerRadius = 0,
        forceCornerRadius = false,
        cornerIsExternal = false,
    } = options;
    if (outerRadius < innerRadius || startAngle === endAngle) return undefined;
    const deltaRadius = outerRadius - innerRadius;
    const cr = getPercentValue(cornerRadius, deltaRadius, 0, true);
    if (cr > 0 && Math.abs(startAngle - endAngle) < 360) {
        return cornerSectorPath(
            cx,
            cy,
            innerRadius,
            outerRadius,
            Math.min(cr, deltaRadius / 2),
            forceCornerRadius,
            cornerIsExternal,
            startAngle,
            endAngle,
        );
    }
    return plainSectorPath(cx, cy, innerRadius, outerRadius, startAngle, endAngle);
}

/**
 * a point with numeric x and y
 */
function isValidPoint(point: Partial<Coordinate> | null | undefined): point is Coordinate {
    return (
        point != null && typeof point.x === 'number' && typeof point.y === 'number' && !Number.isNaN(point.x + point.y)
    );
}

/**
 * the points split into closed runs at invalid points (recharts' getParsedPoints)
 */
function parsedPoints(points: (Partial<Coordinate> | null)[]): Coordinate[][] {
    let segments: Coordinate[][] = [[]];
    for (const entry of points) {
        const last = segments[segments.length - 1];
        if (isValidPoint(entry)) last?.push(entry);
        else if (last && last.length > 0) segments.push([]);
    }
    const first = points[0];
    const last = segments[segments.length - 1];
    if (isValidPoint(first) && last) last.push(first);
    if (segments[segments.length - 1]?.length === 0) segments = segments.slice(0, -1);
    return segments;
}

/**
 * svg path through the points, closed when they form one run (recharts' getSinglePolygonPath)
 */
export function getPolygonPath(points: (Partial<Coordinate> | null)[], connectNulls = false): string {
    let segments = parsedPoints(points);
    if (connectNulls) segments = [segments.flat()];
    const path = segments
        .map((segment) =>
            segment.reduce((result, point, index) => rt`${result}${index === 0 ? 'M' : 'L'}${point.x},${point.y}`, ''),
        )
        .join('');
    return segments.length === 1 ? `${path}Z` : path;
}

/**
 * svg path of a band between two point rings (recharts' getRanglePath)
 */
export function getRangePolygonPath(
    points: (Partial<Coordinate> | null)[],
    baseLinePoints: (Partial<Coordinate> | null)[],
    connectNulls = false,
): string {
    const outer = getPolygonPath(points, connectNulls);
    const inner = getPolygonPath([...baseLinePoints].reverse(), connectNulls);
    return `${outer.slice(-1) === 'Z' ? outer.slice(0, -1) : outer}L${inner.slice(1)}`;
}

/**
 * define pie
 */
export interface PieSettings {
    id: string;
    dataKey: DataKey;
    nameKey: DataKey;
    tooltipType: string | undefined;
    fill: string | undefined;
    cx: number | string;
    cy: number | string;
    startAngle: number;
    endAngle: number;
    paddingAngle: number;
    minAngle: number;
    innerRadius: number | string;
    outerRadius: number | string | ((entry: unknown) => number | string);
    cornerRadius: number | string | undefined;
    maxRadius: number | undefined;
    /** the Pie's own svg attributes, spread into every sector */
    presentationProps: Record<string, unknown>;
}

/**
 * every sector of a pie, with Cell overrides (recharts' computePieSectors)
 */
export function computePieSectors(
    settings: PieSettings,
    displayedData: unknown[],
    cells: Record<string, unknown>[],
    offset: ChartOffset,
): PieSectorItem[] | undefined {
    const { cornerRadius, startAngle, endAngle, dataKey, nameKey, tooltipType } = settings;
    const minAngle = Math.abs(settings.minAngle);
    const deltaAngle = mathSign(endAngle - startAngle) * Math.min(Math.abs(endAngle - startAngle), 360);
    const absDeltaAngle = Math.abs(deltaAngle);
    const paddingAngle = displayedData.length <= 1 ? 0 : (settings.paddingAngle ?? 0);
    const notZeroItemCount = displayedData.filter((entry) => getValueByDataKey(entry, dataKey, 0) !== 0).length;
    const totalPaddingAngle = (absDeltaAngle >= 360 ? notZeroItemCount : notZeroItemCount - 1) * paddingAngle;
    const realTotalAngle = absDeltaAngle - notZeroItemCount * minAngle - totalPaddingAngle;
    const sum = displayedData.reduce<number>((total, entry) => {
        const value = getValueByDataKey(entry, dataKey, 0);
        return total + (isNumber(value) ? value : 0);
    }, 0);
    if (!(sum > 0)) return undefined;
    const maxPieRadius = getMaxRadius(offset.width, offset.height);
    let prev: PieSectorItem | undefined;
    return displayedData.map((entry, i) => {
        const value = getValueByDataKey(entry, dataKey, 0);
        const name = getValueByDataKey(entry, nameKey, i);
        const outer = typeof settings.outerRadius === 'function' ? settings.outerRadius(entry) : settings.outerRadius;
        const coordinate = {
            cx: offset.left + getPercentValue(settings.cx, offset.width, offset.width / 2),
            cy: offset.top + getPercentValue(settings.cy, offset.height, offset.height / 2),
            innerRadius: getPercentValue(settings.innerRadius, maxPieRadius, 0),
            outerRadius: getPercentValue(outer, maxPieRadius, maxPieRadius * 0.8),
            maxRadius: settings.maxRadius || Math.sqrt(offset.width * offset.width + offset.height * offset.height) / 2,
        };
        const percent = (isNumber(value) ? value : 0) / sum;
        const withCell: Record<string, unknown> = { ...(entry as Record<string, unknown>), ...cells[i] };
        const sectorColor = typeof withCell.fill === 'string' ? withCell.fill : settings.fill;
        const tempStartAngle =
            i && prev ? prev.endAngle + mathSign(deltaAngle) * paddingAngle * (value !== 0 ? 1 : 0) : startAngle;
        const tempEndAngle =
            tempStartAngle + mathSign(deltaAngle) * ((value !== 0 ? minAngle : 0) + percent * realTotalAngle);
        const midAngle = (tempStartAngle + tempEndAngle) / 2;
        const middleRadius = (coordinate.innerRadius + coordinate.outerRadius) / 2;
        const tooltipPayload = [
            {
                name,
                value,
                payload: withCell,
                dataKey,
                type: tooltipType,
                color: sectorColor,
                fill: sectorColor,
                graphicalItemId: settings.id,
            },
        ];
        prev = {
            ...settings.presentationProps,
            percent,
            cornerRadius: typeof cornerRadius === 'string' ? parseFloat(cornerRadius) : cornerRadius,
            name,
            tooltipPayload,
            midAngle,
            middleRadius,
            tooltipPosition: polarToCartesian(coordinate.cx, coordinate.cy, middleRadius, midAngle),
            ...withCell,
            ...coordinate,
            value,
            dataKey,
            startAngle: tempStartAngle,
            endAngle: tempEndAngle,
            payload: withCell,
            paddingAngle: mathSign(deltaAngle) * paddingAngle,
        } as PieSectorItem;
        return prev;
    });
}

/**
 * define radar
 */
/**
 * vertices of a radar (recharts' computeRadarPoints)
 */
export function computeRadarPoints(
    model: PolarModel,
    angleAxisId: AxisId,
    radiusAxisId: AxisId,
    data: unknown[],
    dataKey: DataKey,
): { points: RadarPoint[]; baseLinePoints: RadarPoint[]; isRange: boolean } | undefined {
    const angleAxis = model.angleAxes.get(angleAxisId);
    const radiusAxis = model.radiusAxes.get(radiusAxisId);
    if (!angleAxis?.scale || !radiusAxis?.scale) return undefined;
    const { cx, cy } = model.viewBox;
    /** the radius axis is the categorical one in a radial layout, whose tooltip axis it also is */
    const bandSize =
        model.tooltipAxisType === 'radiusAxis'
            ? getBandSizeOfAxis(radiusAxis.scale, radiusAxis.axisTicks, false)
            : getBandSizeOfAxis(angleAxis.scale, angleAxis.axisTicks, false);
    const angleBandSize = angleAxis.settings.type !== 'number' ? (bandSize ?? 0) : 0;
    let isRange = false;
    const points = data.map((entry, i): RadarPoint => {
        const name = getValueByDataKey(entry, angleAxis.settings.dataKey, i);
        const value = getValueByDataKey(entry, dataKey);
        const angle = (angleAxis.scale!.map(name) ?? 0) + angleBandSize;
        const pointValue = Array.isArray(value) ? value[value.length - 1] : value;
        const radius = isNullish(pointValue) ? 0 : (radiusAxis.scale!.map(pointValue) ?? 0);
        if (Array.isArray(value) && value.length >= 2) isRange = true;
        return { ...polarToCartesian(cx, cy, radius, angle), name, value, cx, cy, radius, angle, payload: entry };
    });
    const baseLinePoints: RadarPoint[] = [];
    if (isRange) {
        for (const point of points) {
            if (Array.isArray(point.value)) {
                const base = point.value[0];
                const radius = isNullish(base) ? 0 : (radiusAxis.scale.map(base) ?? 0);
                baseLinePoints.push({ ...point, radius, ...polarToCartesian(cx, cy, radius, point.angle) });
            } else baseLinePoints.push(point);
        }
    }
    return { points, baseLinePoints, isRange };
}

/**
 * define radial bar
 */
/** what the radial bar layout reads from an item (no legend or tooltip, which depend on the layout) */
export type PolarBarSettings = Omit<GraphicalItemSettings, 'legendPayload' | 'tooltip'>;

interface BarPosition {
    offset: number;
    size: number;
}

/**
 * offset and size of a radial bar within its band (recharts' combineAllBarPositions for polar bars)
 */
function polarBarPosition(
    input: PolarInput,
    item: PolarBarSettings,
    barBandSize: number,
    bandSize: number,
): BarPosition | undefined {
    const bars = input.items.filter(
        (other) =>
            other.type === 'radialBar' &&
            !other.hide &&
            (input.layout === 'centric'
                ? other.angleAxisId === item.angleAxisId
                : other.radiusAxisId === item.radiusAxisId),
    );
    const sizeOf = (self: number | string | undefined) => {
        const size = self ?? input.barSize;
        return isNullish(size) ? undefined : getPercentValue(size, 0, 0);
    };
    const stacks = new Map<string, GraphicalItemSettings[]>();
    for (const bar of bars) if (bar.stackId != null) stacks.set(bar.stackId, [...(stacks.get(bar.stackId) ?? []), bar]);
    const sizeList = [
        ...[...stacks].map(([stackId, group]) => ({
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
    const len = sizeList.length;
    if (len < 1) return undefined;
    const maxBarSize = isNullish(item.maxBarSize) ? input.maxBarSize : item.maxBarSize;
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
    return result.find((p) => p.stackId === item.stackId && item.dataKey != null && p.dataKeys.includes(item.dataKey))
        ?.position;
}

/**
 * the [start, end] pairs of a stacked radial bar, or undefined when it isn't stacked
 */
function polarStackedData(input: PolarInput, model: PolarModel, item: PolarBarSettings): number[][] | undefined {
    if (item.stackId == null) return undefined;
    const numericType = input.layout === 'centric' ? 'radiusAxisId' : 'angleAxisId';
    const stacked = input.items.filter(
        (other) =>
            other.type === 'radialBar' &&
            other.stackId === item.stackId &&
            other[numericType] === item[numericType] &&
            !other.hide,
    );
    const tooltip = model.tooltipAxis?.settings;
    const known = new Map<unknown, Record<string, unknown>>();
    for (const other of stacked) {
        const data = other.data ?? input.data;
        data.forEach((entry, index) => {
            const key =
                tooltip?.dataKey == null || tooltip.allowDuplicatedCategory
                    ? index
                    : String(getValueByDataKey(entry, tooltip.dataKey, null));
            const current = known.get(key) ?? {};
            current[other.id] = getValueByDataKey(entry, other.dataKey, 0);
            known.set(key, current);
        });
    }
    const ordered = input.reverseStackOrder ? [...stacked].reverse() : stacked;
    const series = getStackedData(
        Array.from(known.values()),
        ordered.map((other) => other.id),
        input.stackOffset,
    );
    return series.find((entry) => entry.key === item.id);
}

/**
 * every bar of a RadialBar, with Cell overrides (recharts' computeRadialBarDataItems)
 */
export function computeRadialBarSectors(
    input: PolarInput,
    model: PolarModel,
    item: PolarBarSettings,
    cells: Record<string, unknown>[],
): RadialBarSectorItem[] {
    const angleAxis = model.angleAxes.get(item.angleAxisId ?? 0);
    const radiusAxis = model.radiusAxes.get(item.radiusAxisId ?? 0);
    if (!angleAxis?.scale || !radiusAxis?.scale || !angleAxis.axisTicks || !radiusAxis.itemTicks) return [];
    const { layout } = input;
    if (layout !== 'centric' && layout !== 'radial') return [];
    const categorical = layout === 'radial' ? radiusAxis : angleAxis;
    const categoricalTicks = layout === 'radial' ? radiusAxis.itemTicks : angleAxis.axisTicks;
    const bandSize = getBandSizeOfAxis(categorical.scale, categoricalTicks, false) ?? 0;
    const barBandSize = getBandSizeOfAxis(categorical.scale, categoricalTicks, true) ?? input.maxBarSize ?? 0;
    const pos = polarBarPosition(input, item, barBandSize, bandSize);
    if (!pos) return [];
    const numeric = layout === 'radial' ? angleAxis : radiusAxis;
    const numericDomain = numeric.scale!.domain();
    let baseValue: unknown;
    if (numeric.settings.type === 'number') {
        const min = Math.min(numericDomain[0] as number, numericDomain[1] as number);
        const max = Math.max(numericDomain[0] as number, numericDomain[1] as number);
        baseValue = min <= 0 && max >= 0 ? 0 : max < 0 ? max : min;
    } else baseValue = numericDomain[0];
    const stackedData = polarStackedData(input, model, item);
    const { cx, cy, startAngle: rootStartAngle, endAngle: rootEndAngle } = model.viewBox;
    const { minPointSize } = item;
    const cateCoordinate = (axis: PolarAxisModel, ticks: TickItem[], entry: unknown, index: number) => {
        if (axis.settings.type === 'category') return ticks[index] ? ticks[index].coordinate + pos.offset : null;
        const value = getValueByDataKey(entry, axis.settings.dataKey, axis.scale!.domain()[index]);
        if (isNullish(value)) return null;
        const scaled = axis.scale!.map(value);
        if (!isNumber(scaled)) return null;
        return scaled - bandSize / 2 + pos.offset;
    };
    return input.data.map((entry, index) => {
        let value: unknown[];
        if (stackedData) value = truncateByDomain(stackedData[index], numericDomain);
        else {
            const raw = getValueByDataKey(entry, item.dataKey);
            value = Array.isArray(raw) ? raw : [baseValue, raw];
        }
        let innerRadius: number | null | undefined;
        let outerRadius: number | null | undefined;
        let startAngle: number | null | undefined;
        let endAngle: number | null | undefined;
        let background: PolarViewBox | undefined;
        if (layout === 'radial') {
            startAngle = angleAxis.scale!.map(value[0]) ?? rootStartAngle;
            endAngle = angleAxis.scale!.map(value[1]) ?? rootEndAngle;
            innerRadius = cateCoordinate(radiusAxis, radiusAxis.itemTicks!, entry, index);
            if (innerRadius != null) {
                outerRadius = innerRadius + pos.size;
                const deltaAngle = endAngle - startAngle;
                if (Math.abs(minPointSize) > 0 && Math.abs(deltaAngle) < Math.abs(minPointSize))
                    endAngle += mathSign(deltaAngle || minPointSize) * (Math.abs(minPointSize) - Math.abs(deltaAngle));
                background = { cx, cy, innerRadius, outerRadius, startAngle: rootStartAngle, endAngle: rootEndAngle };
            }
        } else {
            innerRadius = radiusAxis.scale!.map(value[0]);
            outerRadius = radiusAxis.scale!.map(value[1]);
            startAngle = cateCoordinate(angleAxis, angleAxis.axisTicks!, entry, index);
            if (innerRadius != null && outerRadius != null && startAngle != null) {
                endAngle = startAngle + pos.size;
                const deltaRadius = outerRadius - innerRadius;
                if (Math.abs(minPointSize) > 0 && Math.abs(deltaRadius) < Math.abs(minPointSize))
                    outerRadius +=
                        mathSign(deltaRadius || minPointSize) * (Math.abs(minPointSize) - Math.abs(deltaRadius));
            }
        }
        return {
            ...(entry as Record<string, unknown>),
            ...(background ? { background } : {}),
            payload: entry,
            value: stackedData ? value : value[1],
            cx,
            cy,
            innerRadius: innerRadius as number,
            outerRadius: outerRadius as number,
            startAngle: startAngle as number,
            endAngle: endAngle as number,
            ...cells[index],
        };
    });
}

/**
 * define attributes
 */
const SVG_ATTRIBUTES = new Set([
    'alignmentBaseline',
    'clipPath',
    'color',
    'cursor',
    'dominantBaseline',
    'fill',
    'fillOpacity',
    'fillRule',
    'filter',
    'fontFamily',
    'fontSize',
    'fontStyle',
    'fontWeight',
    'id',
    'letterSpacing',
    'mask',
    'mixBlendMode',
    'name',
    'opacity',
    'paintOrder',
    'pointerEvents',
    'role',
    'shapeRendering',
    'stroke',
    'strokeDasharray',
    'strokeDashoffset',
    'strokeLinecap',
    'strokeLinejoin',
    'strokeMiterlimit',
    'strokeOpacity',
    'strokeWidth',
    'style',
    'textAnchor',
    'textDecoration',
    'transform',
    'visibility',
]);

/**
 * the svg presentation props among `props` (recharts' svgPropertiesNoEvents allow-list, trimmed to what
 * draws), so data fields spread into a sector or point don't land on the element as attributes
 */
export function pickSvgProps(props: Record<string, unknown> | undefined): Record<string, unknown> {
    const result: Record<string, unknown> = {};
    if (!props) return result;
    for (const [key, value] of Object.entries(props)) {
        if (value === undefined) continue;
        if (SVG_ATTRIBUTES.has(key) || key.startsWith('aria-') || key.startsWith('data-') || key.includes('-'))
            result[key] = value;
    }
    return result;
}

/**
 * element attributes from a props bag: the svg presentation props in kebab-case, plus tabindex and
 * event handlers (recharts' svgPropertiesAndEvents)
 */
export function svgAttributesOf(props: Record<string, unknown> | undefined): Record<string, unknown> {
    const result = toSvgAttributes(pickSvgProps(props));
    if (!props) return result;
    for (const [key, value] of Object.entries(props)) {
        if (/^on[a-z]+$/.test(key) && typeof value === 'function') result[key] = value;
        else if ((key === 'tabindex' || key === 'tabIndex') && value != null) result.tabindex = value;
    }
    return result;
}

/**
 * define props
 */
/** props of PieChart, RadarChart and RadialBarChart (recharts' PolarChartProps) */
export interface PolarChartProps extends ChartProps {
    /** center, as px or a percentage of the chart width / height */
    cx?: number | string;
    cy?: number | string;
    startAngle?: number;
    endAngle?: number;
    /** radii, as px or a percentage of the largest radius that fits */
    innerRadius?: number | string;
    outerRadius?: number | string;
}

/** what a Pie `shape` / `activeShape` snippet receives */
export interface PieSectorShapeProps extends PieSectorItem {
    index: number;
    isActive: boolean;
    tabindex: number;
}

/** what a Pie `label` snippet receives: the sector plus where its label goes */
export interface PieLabelProps extends PieSectorItem {
    index: number;
    x: number;
    y: number;
    textAnchor: TextAnchor;
}

/** what a Pie `labelLine` snippet receives */
export interface PieLabelLineProps extends PieSectorItem {
    index: number;
    points: Coordinate[];
}

/** what a RadialBar `shape` / `activeShape` / `background` snippet receives */
export interface RadialBarShapeProps extends RadialBarSectorItem {
    index: number;
    isActive: boolean;
    class: string;
}

/** what a Radar `shape` snippet receives */
export interface RadarShapeProps extends Record<string, unknown> {
    points: RadarPoint[];
    baseLinePoints: RadarPoint[] | undefined;
    isRange: boolean;
}

/** what a PolarAngleAxis / PolarRadiusAxis `tick` snippet receives */
export interface PolarTickProps extends Record<string, unknown> {
    x: number;
    y: number;
    index: number;
    payload: TickItem;
    textAnchor: TextAnchor;
    verticalAnchor?: VerticalAnchor;
    fill: string | undefined;
    stroke: string;
}
