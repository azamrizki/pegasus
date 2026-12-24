/**
 * Chart components: small, declarative wrappers over the chart primitives (`components/core/chart`) and shadcn's
 * chart container, tooltip and legend (`components/ui/chart`). Each file's docblock shows its props and examples.
 */

/**
 * define export
 */
export type {
    ChartAxisOptions,
    ChartCurve,
    ChartRange,
    ChartRow,
    ChartSeries,
    ChartTooltipOptions,
    ChartValueFormat,
} from '@/frontend/types/components/chart';

export { default as AreaChart } from './AreaChart.svelte';
export { default as BarChart } from './BarChart.svelte';
export { default as ChartRangeSelect } from './ChartRangeSelect.svelte';
export { default as LineChart } from './LineChart.svelte';
export { default as PieChart } from './PieChart.svelte';
export { default as RadarChart } from './RadarChart.svelte';
export { default as RadialChart } from './RadialChart.svelte';
export { default as Sparkline } from './Sparkline.svelte';
