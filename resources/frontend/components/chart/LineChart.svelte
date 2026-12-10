<!--
@component
LineChart — one or more series as lines over a category axis (shadcn's chart-line-* blocks). Curves `natural`
(default), `monotone`, `linear` or `step`; `dots` marks every point, `labels` writes the values above them. A series
with `axis: 'right'` is drawn against a second value axis on the right (shown when `yAxis` is on).

```svelte
<LineChart data={rows} x="month" series={[{ key: 'desktop', label: t('stats.desktop') }]} dots labels />
<LineChart data={snapshots} x="label" series={[{ key: 'throughput', label: t('horizon.throughput') }, { key: 'runtime', label: t('horizon.runtimeSeconds'), axis: 'right' }]} curve="monotone" yAxis legend height={300} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChartAxisOptions, ChartCurve, ChartRow, ChartSeries, ChartTooltipOptions, ChartValueFormat } from './types';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { LabelList, Line, LineChart as CoreLineChart } from '@/frontend/components/core/chart';

    import { numberFormat, seriesColor, toChartConfig, tooltipOptions } from './utils';

    import CartesianAxes from './parts/CartesianAxes.svelte';
    import ChartFrame from './parts/ChartFrame.svelte';
    import ChartLegendLayer from './parts/ChartLegendLayer.svelte';
    import ChartTooltipLayer from './parts/ChartTooltipLayer.svelte';

    /**
     * define types
     */
    interface Props {
        data: ChartRow[];
        /** row field of the category axis */
        x: string;
        series: ChartSeries[];
        curve?: ChartCurve;
        dots?: boolean;
        /** the values above the points */
        labels?: boolean;
        strokeWidth?: number;
        legend?: boolean;
        tooltip?: boolean | ChartTooltipOptions;
        grid?: boolean;
        xAxis?: boolean;
        xFormat?: (value: unknown) => string;
        yAxis?: boolean | ChartAxisOptions;
        valueFormat?: ChartValueFormat;
        height?: number | string;
        class?: string;
    }

    /**
     * define props
     */
    let {
        data,
        x,
        series,
        curve = 'natural',
        dots = false,
        labels = false,
        strokeWidth = 2,
        legend = false,
        tooltip = true,
        grid = true,
        xAxis = true,
        xFormat,
        yAxis = false,
        valueFormat,
        height,
        class: className,
    }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();

    /**
     * define variable
     */
    const config = $derived(toChartConfig(series, (index) => series[index]?.key ?? String(index)));
    const format = $derived(valueFormat ?? numberFormat(i18n.locale));
    const tooltipShown = $derived(tooltipOptions(tooltip));
    const hasRightAxis = $derived(series.some((item) => item.axis === 'right'));

    /**
     * a value label through the chart's format
     */
    function valueLabel(value: unknown): string {
        return typeof value === 'number' ? format(value) : String(value ?? '');
    }
</script>

<ChartFrame {config} {height} class={className}>
    <CoreLineChart {data} margin={{ left: yAxis ? 0 : 12, right: hasRightAxis && yAxis ? 0 : 12, top: labels ? 20 : 5 }}>
        <CartesianAxes {x} {grid} {xAxis} {xFormat} {yAxis} rightAxis={hasRightAxis && yAxis !== false} {format} />
        {#if tooltipShown}
            <ChartTooltipLayer options={tooltipShown} {format} labelKey={x} single={series.length === 1} />
        {/if}
        {#each series as item, index (item.key)}
            {@const color = seriesColor(item, index)}
            <Line
                dataKey={item.key}
                type={curve}
                yAxisId={item.axis === 'right' ? 'right' : 'left'}
                stroke={color}
                {strokeWidth}
                dot={dots || labels ? { fill: color } : false}
                activeDot={dots || labels ? { r: 6 } : undefined}
            >
                {#if labels}
                    <LabelList position="top" offset={12} class="app-chart-label" fontSize={12} formatter={valueLabel} />
                {/if}
            </Line>
        {/each}
        {#if legend}
            <ChartLegendLayer />
        {/if}
    </CoreLineChart>
</ChartFrame>
