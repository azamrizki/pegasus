<!--
@component
RadialChart — values as bars bent around a center (shadcn's chart-radial-* blocks).

- Categories (default): one ring per row, `value` = the value field, `name` = the category field (labels, colors and
  icons from `series` keyed by the category value). `labels` writes the names inside the rings, `grid` adds circles.
- Stacked: `stacked` piles the `series` fields of the first row in one ring (a half circle with `endAngle={180}`).
- Gauge: `max` scales one row's value against a full scale, so the ring fills `value / max` of the arc; `ring` draws
  the muted track ring behind it.

`centerValue` + `centerLabel` write a big value in the middle. Angles run counter-clockwise from 3 o'clock.

```svelte
<RadialChart data={browsers} value="visitors" name="browser" labels />
<RadialChart data={[{ name: 'used', value: 72 }]} value="value" name="name" max={100} ring innerRadius={80} outerRadius={110} centerValue="72%" centerLabel={t('storage.used')} />
<RadialChart data={[{ desktop: 1260, mobile: 570 }]} series={[{ key: 'desktop', label: 'Desktop' }, { key: 'mobile', label: 'Mobile' }]} stacked endAngle={180} centerValue={1830} centerLabel="Visitors" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChartRow, ChartSeries, ChartTooltipOptions, ChartValueFormat } from './types';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { LabelList, PolarAngleAxis, PolarGrid, PolarRadiusAxis, RadialBar, RadialBarChart } from '@/frontend/components/core/chart';

    import { categoryRows, numberFormat, seriesColor, toChartConfig, tooltipOptions } from './utils';

    import ChartCenterLabel from './parts/ChartCenterLabel.svelte';
    import ChartFrame from './parts/ChartFrame.svelte';
    import ChartLegendLayer from './parts/ChartLegendLayer.svelte';
    import ChartTooltipLayer from './parts/ChartTooltipLayer.svelte';

    /**
     * define types
     */
    interface Props {
        data: ChartRow[];
        /** row field holding the ring value (not used when `stacked`) */
        value?: string;
        /** row field naming the ring */
        name?: string;
        /** categories: label/color/icon per `name` value; stacked: the fields piled in one ring */
        series?: ChartSeries[];
        stacked?: boolean;
        /** full scale of a gauge */
        max?: number;
        startAngle?: number;
        endAngle?: number;
        innerRadius?: number;
        outerRadius?: number;
        /** the unfilled part of each ring */
        track?: boolean;
        /** a muted ring behind the bars (gauge look) */
        ring?: boolean;
        grid?: boolean;
        /** category names inside the rings */
        labels?: boolean;
        cornerRadius?: number;
        centerValue?: string | number;
        centerLabel?: string;
        legend?: boolean;
        tooltip?: boolean | ChartTooltipOptions;
        valueFormat?: ChartValueFormat;
        height?: number | string;
        class?: string;
    }

    /**
     * define props
     */
    let {
        data,
        value = 'value',
        name = 'name',
        series = [],
        stacked = false,
        max,
        startAngle = 0,
        endAngle = 360,
        innerRadius,
        outerRadius,
        track,
        ring = false,
        grid = false,
        labels = false,
        cornerRadius,
        centerValue,
        centerLabel,
        legend = false,
        tooltip = true,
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
     *
     * A gauge or a center text wants thin rings near the edge; plain categories start close to the middle.
     */
    const categories = $derived(categoryRows(data, name, series));
    const stackRows = $derived(data.slice(0, 1));
    const config = $derived(stacked ? toChartConfig(series, (index) => series[index]?.key ?? String(index)) : categories.config);
    const format = $derived(valueFormat ?? numberFormat(i18n.locale));
    const tooltipShown = $derived(tooltipOptions(tooltip));
    const center = $derived(typeof centerValue === 'number' ? format(centerValue) : centerValue);
    const hasCenter = $derived(center !== undefined);
    const inner = $derived(innerRadius ?? (stacked || hasCenter ? 80 : 30));
    const outer = $derived(outerRadius ?? 110);
    const showTrack = $derived(track ?? !stacked);

    /**
     * the label of a category key
     */
    function categoryLabel(key: unknown): string {
        return String(categories.config[String(key)]?.label ?? key ?? '');
    }
</script>

<ChartFrame {config} {height} polar class={className}>
    <RadialBarChart data={stacked ? stackRows : categories.rows} {startAngle} {endAngle} innerRadius={inner} outerRadius={outer}>
        {#if max !== undefined}
            <PolarAngleAxis type="number" domain={[0, max]} tick={false} axisLine={false} />
        {/if}
        {#if ring}
            <PolarGrid gridType="circle" radialLines={false} stroke="none" class="app-chart-ring" polarRadius={[outer, inner]} />
        {:else if grid}
            <PolarGrid gridType="circle" />
        {/if}
        {#if tooltipShown}
            <ChartTooltipLayer options={{ hideLabel: true, ...tooltipShown }} {format} nameKey={stacked ? undefined : categories.nameKey} />
        {/if}
        {#if stacked}
            {#each series as item, index (item.key)}
                <RadialBar dataKey={item.key} fill={seriesColor(item, index)} stackId="stack" cornerRadius={cornerRadius ?? 5} class="app-chart-radial-stacked" />
            {/each}
        {:else}
            <RadialBar dataKey={value} background={showTrack} cornerRadius={cornerRadius ?? (hasCenter ? 10 : undefined)}>
                {#if labels}
                    <LabelList position="insideStart" dataKey={categories.nameKey} class="app-chart-radial-label" fontSize={11} formatter={categoryLabel} />
                {/if}
            </RadialBar>
        {/if}
        {#if hasCenter && center !== undefined}
            <PolarRadiusAxis tick={false} tickLine={false} axisLine={false}>
                <ChartCenterLabel value={center} caption={centerLabel} placement={stacked && endAngle - startAngle <= 180 ? 'above' : 'center'} size={stacked ? 'sm' : 'lg'} />
            </PolarRadiusAxis>
        {/if}
        {#if legend}
            <ChartLegendLayer nameKey={stacked ? undefined : categories.nameKey} />
        {/if}
    </RadialBarChart>
</ChartFrame>
