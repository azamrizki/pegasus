<!--
@component
RadarChart — one or more series around the categories of the `x` field (shadcn's chart-radar-* blocks). `grid`
draws a `polygon` (default) or `circle` web, or `none`; `gridFill` tints it with the first series' color;
`radialLines={false}` keeps only the rings; `dots` marks the points; `lines` draws outlines without fill.

```svelte
<RadarChart data={rows} x="month" series={[{ key: 'desktop', label: t('stats.desktop') }]} dots />
<RadarChart data={rows} x="month" series={[{ key: 'desktop', label: t('stats.desktop') }, { key: 'mobile', label: t('stats.mobile') }]} grid="circle" legend />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChartRow, ChartSeries, ChartTooltipOptions, ChartValueFormat } from './types';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { PolarAngleAxis, PolarGrid, Radar, RadarChart as CoreRadarChart } from '@/frontend/components/core/chart';

    import { numberFormat, seriesColor, toChartConfig, tooltipOptions } from './utils';

    import ChartFrame from './parts/ChartFrame.svelte';
    import ChartLegendLayer from './parts/ChartLegendLayer.svelte';
    import ChartTooltipLayer from './parts/ChartTooltipLayer.svelte';

    /**
     * define types
     */
    interface Props {
        data: ChartRow[];
        /** row field of the angle axis (the categories around the web) */
        x: string;
        series: ChartSeries[];
        grid?: 'polygon' | 'circle' | 'none';
        /** tint the web with the first series' color */
        gridFill?: boolean;
        /** the spokes from the center to each category */
        radialLines?: boolean;
        dots?: boolean;
        /** outlines only, no fill */
        lines?: boolean;
        legend?: boolean;
        tooltip?: boolean | ChartTooltipOptions;
        xFormat?: (value: unknown) => string;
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
        grid = 'polygon',
        gridFill = false,
        radialLines = true,
        dots = false,
        lines = false,
        legend = false,
        tooltip = true,
        xFormat,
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
    const gridColor = $derived(series[0] ? seriesColor(series[0], 0) : undefined);

    /**
     * a category tick as text
     */
    function categoryTick(value: unknown): string {
        return xFormat ? xFormat(value) : String(value);
    }
</script>

<ChartFrame {config} {height} polar class={className}>
    <CoreRadarChart {data} margin={legend ? { top: -40, bottom: -10, left: 0, right: 0 } : undefined}>
        {#if tooltipShown}
            <ChartTooltipLayer options={{ indicator: series.length > 1 ? 'line' : 'dot', ...tooltipShown }} {format} labelKey={x} />
        {/if}
        <PolarAngleAxis dataKey={x} tickFormatter={categoryTick} />
        {#if grid !== 'none'}
            <PolarGrid
                gridType={grid}
                {radialLines}
                class={gridFill ? 'app-chart-radar-fill' : undefined}
                style={gridFill && gridColor ? `--chart-grid-fill: ${gridColor}` : undefined}
            />
        {/if}
        {#each series as item, index (item.key)}
            {@const color = seriesColor(item, index)}
            <Radar
                dataKey={item.key}
                fill={color}
                fillOpacity={lines ? 0 : index === 0 ? 0.6 : undefined}
                stroke={lines ? color : undefined}
                strokeWidth={lines ? 2 : undefined}
                dot={dots ? { r: 4, fillOpacity: 1 } : false}
            />
        {/each}
        {#if legend}
            <ChartLegendLayer class="app-chart-radar-legend" />
        {/if}
    </CoreRadarChart>
</ChartFrame>
