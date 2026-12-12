/**
 * define import
 */
import type { IconName } from '@/frontend/components/ui/icon';
import type { Component } from 'svelte';

/**
 * define types
 *
 * Shapes shared by the chart components (AreaChart, BarChart, LineChart, PieChart, RadarChart, RadialChart).
 */

/**
 * One series of a cartesian or radar chart (`key` = the row field holding its values), or one category of a pie or
 * radial chart (`key` = the value of the row's `name` field). `color` defaults to `var(--chart-1..5)` in order.
 */
export interface ChartSeries {
    key: string;
    label?: string;
    color?: string;
    icon?: Component | IconName;
    /** cartesian charts: draw the series against a second value axis on the right */
    axis?: 'left' | 'right';
}

/** one data row: the x / name field plus one field per series */
export type ChartRow = object;

/** turns a value into the text shown in the tooltip, the labels and the center text */
export type ChartValueFormat = (value: number) => string;

/** the line shape of an area, line or radar series */
export type ChartCurve = 'natural' | 'monotone' | 'linear' | 'step';

/** the tooltip options; `false` hides the tooltip */
export interface ChartTooltipOptions {
    /** the marker before each row */
    indicator?: 'dot' | 'line' | 'dashed';
    hideLabel?: boolean;
    hideIndicator?: boolean;
    /** highlight the hovered column / band */
    cursor?: boolean;
    /** turns the hovered x value into the tooltip title */
    labelFormat?: (label: unknown) => string;
}

/** one option of a chart's range selector; `days` filters the rows client side by their date field */
export interface ChartRange {
    value: string;
    label: string;
    days?: number;
}

/** the value axis options; `true` shows it with the defaults */
export interface ChartAxisOptions {
    /** room for the tick labels, in px */
    width?: number;
    /** false keeps whole numbers only (counts) */
    decimals?: boolean;
}
