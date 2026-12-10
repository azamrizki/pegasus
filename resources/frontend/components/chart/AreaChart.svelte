<!--
@component
AreaChart — one or more series as filled areas over a category axis (shadcn's chart-area-* blocks). Curves `natural`
(default), `monotone`, `linear` or `step`; `stacked` piles the series, `expand` piles them to 100%; `gradient` fades
the fill. `ranges` adds a period switch above the chart (chart-area-interactive): a range with `days` filters the
rows by their `x` date on the client, and `onrangechange` lets the page reload its data instead.

```svelte
<AreaChart data={rows} x="month" series={[{ key: 'desktop', label: t('stats.desktop') }, { key: 'mobile', label: t('stats.mobile') }]} stacked legend />
<AreaChart data={points} x="date" series={[{ key: 'count', label: t('dashboard.totalOperators') }]} gradient curve="monotone" yAxis={{ decimals: false }} height={250} xFormat={(date) => String(date).slice(5)} />
<AreaChart data={visitors} x="date" series={series} gradient stacked legend ranges={[{ value: '90d', label: t('x.last3Months'), days: 90 }, { value: '30d', label: t('x.last30Days'), days: 30 }]} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChartAxisOptions, ChartCurve, ChartRange, ChartRow, ChartSeries, ChartTooltipOptions, ChartValueFormat } from './types';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { Area, AreaChart as CoreAreaChart } from '@/frontend/components/core/chart';

    import { filterByRange, numberFormat, seriesColor, toChartConfig, tooltipOptions } from './utils';

    import ChartRangeSelect from './ChartRangeSelect.svelte';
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
        stacked?: boolean;
        /** stack to 100% */
        expand?: boolean;
        gradient?: boolean;
        /** opacity of the fill; 0.4 for a solid fill, the chart default (0.6) for a gradient */
        fillOpacity?: number;
        legend?: boolean;
        tooltip?: boolean | ChartTooltipOptions;
        grid?: boolean;
        xAxis?: boolean;
        xFormat?: (value: unknown) => string;
        yAxis?: boolean | ChartAxisOptions;
        valueFormat?: ChartValueFormat;
        height?: number | string;
        ranges?: ChartRange[];
        range?: string;
        onrangechange?: (value: string) => void;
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
        stacked = false,
        expand = false,
        gradient = false,
        fillOpacity,
        legend = false,
        tooltip = true,
        grid = true,
        xAxis = true,
        xFormat,
        yAxis = false,
        valueFormat,
        height,
        ranges,
        range = $bindable(ranges?.[0]?.value),
        onrangechange,
        class: className,
    }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();

    /**
     * define variable
     *
     * Gradient ids are unique per instance, so two charts on one page never share a fill.
     */
    const uid = $props.id();
    const config = $derived(toChartConfig(series, (index) => series[index]?.key ?? String(index)));
    const format = $derived(valueFormat ?? numberFormat(i18n.locale));
    const tooltipShown = $derived(tooltipOptions(tooltip));
    const rows = $derived(filterByRange(data, x, ranges?.find((option) => option.value === range)));
    const stackId = $derived(stacked || expand ? 'stack' : undefined);
    const hasRightAxis = $derived(series.some((item) => item.axis === 'right'));

    /**
     * the svg id of a series' gradient
     */
    function gradientId(index: number): string {
        return `${uid}-fill-${index}`;
    }
</script>

{#snippet toolbar()}
    <ChartRangeSelect ranges={ranges ?? []} bind:value={range} onchange={onrangechange} />
{/snippet}

<ChartFrame {config} {height} class={className} toolbar={ranges?.length ? toolbar : undefined}>
    <CoreAreaChart data={rows} margin={{ left: yAxis ? 0 : 12, right: hasRightAxis && yAxis ? 0 : 12, top: expand ? 12 : 5 }} stackOffset={expand ? 'expand' : 'none'}>
        {#if gradient}
            <defs>
                {#each series as item, index (item.key)}
                    <linearGradient id={gradientId(index)} x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stop-color={seriesColor(item, index)} stop-opacity={0.8} />
                        <stop offset="95%" stop-color={seriesColor(item, index)} stop-opacity={0.1} />
                    </linearGradient>
                {/each}
            </defs>
        {/if}
        <CartesianAxes {x} {grid} {xAxis} {xFormat} {yAxis} rightAxis={hasRightAxis && yAxis !== false} {format} percent={expand} />
        {#if tooltipShown}
            <ChartTooltipLayer options={tooltipShown} {format} labelKey={x} single={series.length === 1} />
        {/if}
        {#each series as item, index (item.key)}
            <Area
                dataKey={item.key}
                type={curve}
                yAxisId={item.axis === 'right' ? 'right' : 'left'}
                fill={gradient ? `url(#${gradientId(index)})` : seriesColor(item, index)}
                fillOpacity={gradient ? fillOpacity : (fillOpacity ?? 0.4)}
                stroke={seriesColor(item, index)}
                {stackId}
            />
        {/each}
        {#if legend}
            <ChartLegendLayer />
        {/if}
    </CoreAreaChart>
</ChartFrame>
