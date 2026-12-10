<!--
@component
BarChart — one or more series as bars (shadcn's chart-bar-* blocks). Vertical bars by default, `horizontal` lays them
along the category axis on the left; several series sit side by side, or on top of each other with `stacked`.
`labels` writes the value at the end of each bar (`'inside'` also writes the category inside a horizontal bar);
`negative` colors bars below zero with `negativeColor`; `activeIndex` outlines one bar. A row's `fill` field colors
that bar (one color per category, as in chart-bar-mixed).

```svelte
<BarChart data={rows} x="month" series={[{ key: 'desktop', label: t('stats.desktop') }, { key: 'mobile', label: t('stats.mobile') }]} legend />
<BarChart data={rows} x="month" series={[{ key: 'desktop', label: t('stats.desktop') }]} horizontal labels="inside" xFormat={(month) => String(month).slice(0, 3)} />
<BarChart data={balance} x="month" series={[{ key: 'net', label: t('wallet.net') }]} negative labels />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { BarShapeProps } from '@/frontend/components/core/chart';
    import type { ChartAxisOptions, ChartRow, ChartSeries, ChartTooltipOptions, ChartValueFormat } from './types';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { Bar, BarChart as CoreBarChart, Cell, LabelList, Rectangle } from '@/frontend/components/core/chart';

    import { field, numberFormat, seriesColor, toChartConfig, tooltipOptions } from './utils';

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
        horizontal?: boolean;
        stacked?: boolean;
        /** value labels at the end of the bars; 'inside' also puts the category inside a horizontal bar */
        labels?: boolean | 'inside';
        /** color the bars below zero with `negativeColor` */
        negative?: boolean;
        negativeColor?: string;
        /** index of the bar drawn as active (dashed outline) */
        activeIndex?: number;
        /** corner radius of the bars */
        radius?: number;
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
        horizontal = false,
        stacked = false,
        labels = false,
        negative = false,
        negativeColor = 'var(--chart-2)',
        activeIndex,
        radius,
        legend = false,
        tooltip = true,
        grid,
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
    const corner = $derived(radius ?? (horizontal ? 5 : series.length > 1 ? 4 : 8));
    const hasRightAxis = $derived(series.some((item) => item.axis === 'right'));
    const margin = $derived(horizontal ? { left: labels === 'inside' ? 0 : -20, right: labels ? 40 : 5 } : { top: labels ? 20 : 5 });

    /**
     * the corners of a bar: a stack rounds only its outer ends
     */
    function barRadius(index: number): number | number[] {
        if (!stacked || series.length < 2) return corner;
        const first = index === 0;
        const last = index === series.length - 1;
        if (horizontal) return [first ? corner : 0, last ? corner : 0, last ? corner : 0, first ? corner : 0];
        return [last ? corner : 0, last ? corner : 0, first ? corner : 0, first ? corner : 0];
    }

    /**
     * a value label through the chart's format
     */
    function valueLabel(value: unknown): string {
        return typeof value === 'number' ? format(value) : String(value ?? '');
    }

    /**
     * a category label through the tick format
     */
    function categoryLabel(value: unknown): string {
        return xFormat ? xFormat(value) : String(value ?? '');
    }
</script>

<ChartFrame {config} {height} class={className}>
    <CoreBarChart data={data} layout={horizontal ? 'vertical' : 'horizontal'} {margin}>
        <CartesianAxes
            {x}
            layout={horizontal ? 'vertical' : 'horizontal'}
            grid={grid ?? !horizontal}
            xAxis={xAxis && labels !== 'inside'}
            {xFormat}
            {yAxis}
            rightAxis={hasRightAxis && yAxis !== false && !horizontal}
            {format}
        />
        {#if tooltipShown}
            <ChartTooltipLayer options={{ hideLabel: series.length === 1, ...tooltipShown }} {format} labelKey={x} single={series.length === 1} />
        {/if}
        {#each series as item, index (item.key)}
            <Bar
                dataKey={item.key}
                fill={seriesColor(item, index)}
                radius={barRadius(index)}
                stackId={stacked ? 'stack' : undefined}
                yAxisId={horizontal ? undefined : item.axis === 'right' ? 'right' : 'left'}
                shape={activeIndex === undefined ? undefined : shape}
            >
                {#if negative}
                    {#each data as row, rowIndex (rowIndex)}
                        {@const value = Number(field(row, item.key))}
                        <Cell fill={value < 0 ? negativeColor : seriesColor(item, index)} />
                    {/each}
                {/if}
                {#if labels === 'inside' && horizontal && index === 0}
                    <LabelList dataKey={x} position="insideLeft" offset={8} class="app-chart-label-inside" fontSize={12} formatter={categoryLabel} />
                {/if}
                {#if labels && !stacked}
                    <LabelList position={horizontal ? 'right' : 'top'} offset={horizontal ? 8 : 12} class="app-chart-label" fontSize={12} formatter={valueLabel} />
                {/if}
            </Bar>
        {/each}
        {#if legend}
            <ChartLegendLayer />
        {/if}
    </CoreBarChart>
</ChartFrame>

{#snippet shape({ index, x: left, y, width, height: barHeight, radius: barCorner, fill, payload, ...props }: BarShapeProps)}
    {#if index === activeIndex}
        <Rectangle
            x={left}
            {y}
            {width}
            height={barHeight}
            radius={barCorner}
            fill={fill as string}
            stroke-width={2}
            name={props.name as string}
            fill-opacity={0.8}
            stroke={(payload as { fill?: string }).fill ?? (fill as string)}
            stroke-dasharray={4}
            stroke-dashoffset={4}
        />
    {:else}
        <Rectangle x={left} {y} {width} height={barHeight} radius={barCorner} fill={fill as string} name={props.name as string} />
    {/if}
{/snippet}
