/**
 * define import
 */
import type { Snippet } from 'svelte';
import type { HTMLAttributes } from 'svelte/elements';

/**
 * define types
 *
 * Shapes shared by every chart part. They mirror recharts 3.8 so ported chart code reads the same:
 * a `TooltipPayloadEntry` is what recharts hands to a Tooltip `content`, a `LegendPayloadEntry` what it
 * hands to a Legend `content`.
 */
export type ChartLayout = 'horizontal' | 'vertical' | 'centric' | 'radial';
export type ChartName =
    | 'BarChart'
    | 'LineChart'
    | 'AreaChart'
    | 'ComposedChart'
    | 'PieChart'
    | 'RadarChart'
    | 'RadialBarChart';
export type DataKey = string | number | ((entry: any) => unknown);
export type AxisId = string | number;
export type AxisType = 'xAxis' | 'yAxis' | 'angleAxis' | 'radiusAxis';
export type AxisDomainItem = number | ((value: number) => number) | 'auto' | 'dataMin' | 'dataMax' | (string & {});
export type AxisDomain =
    | AxisDomainItem[]
    | ((dataDomain: [number, number], allowDataOverflow: boolean) => [number, number]);
export type ScaleType = 'auto' | 'linear' | 'band' | 'point' | 'log' | 'sqrt' | 'time' | 'utc';
export type StackOffset = 'none' | 'expand' | 'sign' | 'positive' | 'silhouette' | 'wiggle';
export type CurveType =
    | 'basis'
    | 'basisClosed'
    | 'basisOpen'
    | 'bump'
    | 'bumpX'
    | 'bumpY'
    | 'linear'
    | 'linearClosed'
    | 'monotone'
    | 'monotoneX'
    | 'monotoneY'
    | 'natural'
    | 'step'
    | 'stepAfter'
    | 'stepBefore';
export type Interval =
    | number
    | 'preserveStart'
    | 'preserveEnd'
    | 'preserveStartEnd'
    | 'equidistantPreserveStart'
    | 'equidistantPreserveEnd';
export type AnimationEasing = 'ease' | 'ease-in' | 'ease-out' | 'ease-in-out' | 'linear';
/** 'auto' animates unless the user prefers reduced motion, like recharts */
export type AnimationActive = boolean | 'auto';
export type TextAnchor = 'start' | 'middle' | 'end' | 'inherit';
export type VerticalAnchor = 'start' | 'middle' | 'end';
export type LabelPosition =
    | 'top'
    | 'left'
    | 'right'
    | 'bottom'
    | 'inside'
    | 'outside'
    | 'insideLeft'
    | 'insideRight'
    | 'insideTop'
    | 'insideBottom'
    | 'insideTopLeft'
    | 'insideBottomLeft'
    | 'insideTopRight'
    | 'insideBottomRight'
    | 'insideStart'
    | 'insideEnd'
    | 'end'
    | 'center'
    | 'middle';
/** svg presentation attributes forwarded as-is (fill, stroke, strokeWidth → stroke-width, ...) */
export type SvgAttributes = Record<string, unknown>;

export interface Margin {
    top?: number;
    right?: number;
    bottom?: number;
    left?: number;
}

/** plot area: the chart size minus margins, axes, legend and brush */
export interface ChartOffset {
    top: number;
    right: number;
    bottom: number;
    left: number;
    width: number;
    height: number;
    brushBottom: number;
}

export interface CartesianViewBox {
    x: number;
    y: number;
    width: number;
    height: number;
}

export interface PolarViewBox {
    cx: number;
    cy: number;
    innerRadius: number;
    outerRadius: number;
    startAngle: number;
    endAngle: number;
    clockWise?: boolean;
}

export interface Coordinate {
    x: number;
    y: number;
}

/** recharts' immutable scale wrapper around a d3 scale */
export interface ChartScale {
    domain: () => unknown[];
    range: () => [number, number];
    bandwidth?: () => number;
    ticks?: (count?: number) => unknown[];
    map: (input: unknown, options?: { position?: 'start' | 'middle' | 'end' }) => number | undefined;
    isInRange: (value: number) => boolean;
}

export interface TickItem {
    value: any;
    coordinate: number;
    index: number;
    offset?: number;
    tickCoord?: number;
    isShow?: boolean;
    tickSize?: number;
}

/** settings an XAxis / YAxis reports to the chart (recharts' cartesianAxis slice) */
export interface CartesianAxisSettings {
    id: AxisId;
    axisType: 'xAxis' | 'yAxis';
    allowDataOverflow: boolean;
    allowDecimals: boolean;
    allowDuplicatedCategory: boolean;
    angle: number;
    dataKey: DataKey | undefined;
    domain: AxisDomain | undefined;
    hide: boolean;
    includeHidden: boolean;
    interval: Interval;
    minTickGap: number;
    mirror: boolean;
    name: string | undefined;
    orientation: 'top' | 'bottom' | 'left' | 'right';
    padding: { left?: number; right?: number; top?: number; bottom?: number } | 'gap' | 'no-gap';
    reversed: boolean;
    scale: ScaleType;
    tick: unknown;
    tickCount: number;
    tickFormatter: ((value: any, index: number) => string) | undefined;
    ticks: unknown[] | undefined;
    type: 'number' | 'category';
    unit: string | undefined;
    niceTicks: 'auto' | 'none' | 'adaptive' | 'snap125';
    /** XAxis height / YAxis width */
    height: number;
    width: number;
}

/** a cartesian axis after domain, range and scale are known */
export interface AxisModel {
    settings: CartesianAxisSettings;
    realScaleType: string | undefined;
    domain: unknown[] | undefined;
    range: [number, number] | undefined;
    scale: ChartScale | undefined;
    niceTicks: number[] | undefined;
    isCategorical: boolean;
    categoricalDomain: unknown[] | undefined;
    duplicateDomain: unknown[] | undefined;
    /** ticks used to place bars, lines and areas */
    itemTicks: TickItem[] | undefined;
    /** ticks the axis line shows, before interval filtering */
    axisTicks: TickItem[] | undefined;
    bandSize: number;
    /** where the axis sits: x/y of its box, plus its width/height */
    x: number;
    y: number;
    width: number;
    height: number;
}

/** settings a graphical item reports to the chart (recharts' graphicalItems slice) */
export interface GraphicalItemSettings {
    id: string;
    type: 'bar' | 'line' | 'area' | 'pie' | 'radar' | 'radialBar';
    dataKey: DataKey | undefined;
    data: unknown[] | undefined;
    hide: boolean;
    xAxisId: AxisId;
    yAxisId: AxisId;
    /** polar items (Pie, Radar, RadialBar): the angle and radius axes they are drawn against */
    angleAxisId?: AxisId;
    radiusAxisId?: AxisId;
    stackId: string | undefined;
    barSize: number | string | undefined;
    maxBarSize: number | undefined;
    minPointSize: number;
    baseValue: number | 'dataMin' | 'dataMax' | undefined;
    connectNulls: boolean;
    hasCustomShape: boolean;
    /** legend items this graphical item contributes */
    legendPayload: LegendPayloadEntry[];
    /** tooltip settings this graphical item contributes */
    tooltip: TooltipEntrySettings;
}

export interface TooltipEntrySettings {
    dataDefinedOnItem: unknown[] | undefined;
    /** position of the active point for defaultIndex (Line, Area, Pie...), undefined to use the axis tick */
    getPosition: (index: string) => Coordinate | undefined;
    settings: {
        stroke?: string;
        strokeWidth?: number | string;
        fill?: string;
        dataKey?: DataKey;
        nameKey?: DataKey;
        name?: string;
        hide?: boolean;
        type?: string;
        color?: string;
        unit?: string;
        graphicalItemId: string;
    };
}

/** one row of a tooltip, as recharts passes it to Tooltip `content` */
export interface TooltipPayloadEntry {
    dataKey?: DataKey;
    name?: string;
    value?: any;
    payload?: any;
    color?: string;
    fill?: string;
    stroke?: string;
    strokeWidth?: number | string;
    unit?: string;
    hide?: boolean;
    type?: string;
    nameKey?: DataKey;
    graphicalItemId?: string;
}

/** one legend item, as recharts passes it to Legend `content` */
export interface LegendPayloadEntry {
    value: string | undefined;
    dataKey?: DataKey;
    color?: string;
    type?: string;
    inactive?: boolean;
    payload?: unknown;
}

/** props a Tooltip `content` snippet receives */
export interface TooltipContentProps {
    active: boolean;
    payload: TooltipPayloadEntry[];
    label: any;
    activeIndex: string | null;
    coordinate: Coordinate | undefined;
    accessibilityLayer: boolean;
}

/** formatting props a Tooltip passes on to the default content (recharts' DefaultTooltipContent) */
export interface DefaultTooltipContentProps extends TooltipContentProps {
    separator?: string;
    labelFormatter?: (label: any, payload: TooltipPayloadEntry[]) => unknown;
    formatter?: (
        value: any,
        name: any,
        item: TooltipPayloadEntry,
        index: number,
        payload: TooltipPayloadEntry[],
    ) => unknown;
    itemSorter?: 'name' | 'value' | 'dataKey' | ((item: TooltipPayloadEntry) => number | string | undefined);
    contentStyle?: string;
    itemStyle?: string;
    labelStyle?: string;
    labelClassName?: string;
    wrapperClassName?: string;
}

/** props a Legend `content` snippet receives */
export interface LegendContentProps {
    payload: LegendPayloadEntry[];
    layout: 'horizontal' | 'vertical';
    align: 'left' | 'center' | 'right';
    verticalAlign: 'top' | 'middle' | 'bottom';
    iconSize: number;
    iconType?: string;
    inactiveColor: string;
    formatter?: (value: any, entry: LegendPayloadEntry, index: number) => unknown;
    chartWidth: number;
    chartHeight: number;
    margin: Required<Margin>;
}

export interface LegendSettings {
    layout: 'horizontal' | 'vertical';
    align: 'left' | 'center' | 'right';
    verticalAlign: 'top' | 'middle' | 'bottom';
    itemSorter: 'value' | 'dataKey' | ((entry: LegendPayloadEntry) => number | string) | null;
}

export interface TooltipSettings {
    shared: boolean | undefined;
    trigger: 'hover' | 'click';
    axisId: AxisId;
    active: boolean | undefined;
    defaultIndex: string | undefined;
}

/** what the pointer or keyboard last activated (recharts' tooltip interaction state) */
export interface TooltipInteraction {
    active: boolean;
    index: string | null;
    dataKey: DataKey | undefined;
    coordinate: Coordinate | undefined;
    graphicalItemId: string | undefined;
}

/** a bar after layout, as recharts hands it to `shape` and `activeBar` */
export interface BarRectangleItem {
    x: number;
    y: number;
    width: number;
    height: number;
    value: any;
    payload: any;
    background: CartesianViewBox;
    tooltipPosition: Coordinate;
    stackedBarStart: number;
    originalDataIndex: number;
    parentViewBox: CartesianViewBox;
    [key: string]: unknown;
}

/** a point of a Line or Area after layout */
export interface CurvePoint {
    x: number | null;
    y: number | null;
    value: any;
    payload: any;
}

/** what a Dot / activeDot snippet receives */
export interface DotProps extends SvgAttributes {
    cx: number;
    cy: number;
    r: number;
    index: number;
    dataKey: DataKey | undefined;
    value: any;
    payload: any;
}

/** one LabelList entry: the box the label is placed against */
export interface LabelListEntry {
    /** box of a cartesian entry; polar entries (pie, radial bar) only have a polar `viewBox` */
    x?: number;
    y?: number;
    width?: number;
    height?: number;
    value: any;
    payload: any;
    viewBox: CartesianViewBox | PolarViewBox;
    parentViewBox: CartesianViewBox | undefined;
    fill: string | undefined;
}

/** what a Label / LabelList `content` snippet receives */
export interface LabelContentProps extends SvgAttributes {
    viewBox: CartesianViewBox | PolarViewBox | undefined;
    value: any;
    index?: number;
    position?: LabelPosition;
    offset: number;
}

/** a snippet rendered inside one of the svg z-index layers */
export interface LayerEntry {
    readonly id: number;
    readonly zIndex: number;
    readonly snippet: Snippet;
}

/** a snippet rendered in the wrapper div next to the svg (tooltip, legend) */
export interface HtmlLayerEntry {
    readonly id: number;
    readonly slot: 'tooltip' | 'legend';
    readonly snippet: Snippet;
}

/** props of BarChart, LineChart, AreaChart, ComposedChart (and later the polar charts) */
export interface ChartProps extends Omit<HTMLAttributes<HTMLDivElement>, 'title'> {
    layout?: ChartLayout;
    data?: unknown[];
    /** fixed size; inside a ResponsiveContainer the container's size wins */
    width?: number;
    height?: number;
    margin?: Margin;
    barCategoryGap?: number | string;
    barGap?: number | string;
    barSize?: number | string;
    maxBarSize?: number;
    stackOffset?: StackOffset;
    reverseStackOrder?: boolean;
    baseValue?: number | 'dataMin' | 'dataMax';
    accessibilityLayer?: boolean;
    title?: string;
    desc?: string;
    defaultTooltipEventType?: 'axis' | 'item';
    validateTooltipEventTypes?: ('axis' | 'item')[];
    ref?: HTMLDivElement | null;
    children?: Snippet;
}

/** what a custom axis `tick` snippet receives */
export interface AxisTickProps extends SvgAttributes {
    x: number;
    y: number;
    index: number;
    payload: TickItem;
    visibleTicksCount: number;
    textAnchor: TextAnchor;
    verticalAnchor: VerticalAnchor;
    fill: string;
    stroke: string;
    angle: number;
    tickFormatter: ((value: any, index: number) => string) | undefined;
    class?: string;
}

/** props XAxis and YAxis share */
export interface CartesianAxisProps extends SvgAttributes {
    dataKey?: DataKey;
    type?: 'number' | 'category';
    domain?: AxisDomain;
    allowDataOverflow?: boolean;
    allowDecimals?: boolean;
    allowDuplicatedCategory?: boolean;
    includeHidden?: boolean;
    hide?: boolean;
    name?: string;
    unit?: string;
    scale?: ScaleType;
    reversed?: boolean;
    mirror?: boolean;
    ticks?: unknown[];
    tickCount?: number;
    tickFormatter?: (value: any, index: number) => string;
    interval?: Interval;
    minTickGap?: number;
    angle?: number;
    niceTicks?: 'auto' | 'none' | 'adaptive' | 'snap125';
    axisLine?: boolean | SvgAttributes;
    tickLine?: boolean | SvgAttributes;
    tick?: boolean | SvgAttributes | Snippet<[AxisTickProps]>;
    tickSize?: number;
    tickMargin?: number;
    stroke?: string;
    textAnchor?: TextAnchor;
    /** a text label for the axis (or put <Label> children inside the axis) */
    label?: string | number;
    zIndex?: number;
    class?: string;
    children?: Snippet;
}

/** what a Bar `shape` / `activeBar` snippet receives */
export interface BarShapeProps extends BarRectangleItem {
    index: number;
    dataKey: DataKey | undefined;
    isActive: boolean;
    radius?: number | number[];
    class?: string;
}

/** a graphical item's `label` prop: true, LabelList props, or a custom label snippet */
export type ItemLabel = boolean | SvgAttributes | Snippet<[LabelContentProps]>;

/** what a custom Tooltip `cursor` snippet receives */
export interface CursorProps extends SvgAttributes {
    points?: Coordinate[];
    x?: number;
    y?: number;
    width?: number;
    height?: number;
    payload: TooltipPayloadEntry[];
    payloadIndex: string | null;
    class: string;
}

/** a Line / Area `dot` or `activeDot` prop: on/off, extra attributes, or a custom snippet */
export type ItemDot = boolean | SvgAttributes | Snippet<[DotProps]>;
