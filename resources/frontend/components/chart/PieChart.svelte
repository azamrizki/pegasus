<!--
@component
PieChart — one value per row as slices (shadcn's chart-pie-* blocks). `donut` cuts the middle out and can hold
`centerValue` + `centerLabel`; `labels` writes each slice's value outside (`'inside'`: the category name inside);
`legend` lists the categories below; `separator={false}` drops the gap between slices; `activeIndex` pulls one slice
out. Categories are the values of the row's `name` field; `series` gives them labels, colors and icons (keyed by that
value), otherwise the value itself is the label and the colors run through `var(--chart-1..5)`.

```svelte
<PieChart data={roles} value="count" name="name" donut centerValue={total} centerLabel={t('dashboard.totalOperators')} />
<PieChart data={browsers} value="visitors" name="browser" series={[{ key: 'chrome', label: 'Chrome' }, { key: 'safari', label: 'Safari' }]} legend />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { PieLabelProps, PieSectorShapeProps } from '@/frontend/components/core/chart';
    import type { ChartRow, ChartSeries, ChartTooltipOptions, ChartValueFormat } from './types';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { LabelList, Pie, PieChart as CorePieChart, Sector, Text } from '@/frontend/components/core/chart';

    import { categoryRows, numberFormat, tooltipOptions } from './utils';

    import ChartCenterLabel from './parts/ChartCenterLabel.svelte';
    import ChartFrame from './parts/ChartFrame.svelte';
    import ChartLegendLayer from './parts/ChartLegendLayer.svelte';
    import ChartTooltipLayer from './parts/ChartTooltipLayer.svelte';

    /**
     * define types
     */
    interface Props {
        data: ChartRow[];
        /** row field holding the slice value */
        value: string;
        /** row field naming the slice */
        name: string;
        /** label, color and icon per category, keyed by the `name` value */
        series?: ChartSeries[];
        donut?: boolean;
        /** big text in the middle of a donut; a number goes through the value format */
        centerValue?: string | number;
        centerLabel?: string;
        /** slice values outside the pie; 'inside' writes the category names inside the slices */
        labels?: boolean | 'inside';
        legend?: boolean;
        /** the gap between slices */
        separator?: boolean;
        /** index of the slice pulled out */
        activeIndex?: number;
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
        value,
        name,
        series = [],
        donut = false,
        centerValue,
        centerLabel,
        labels = false,
        legend = false,
        separator = true,
        activeIndex,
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
     */
    const categories = $derived(categoryRows(data, name, series));
    const format = $derived(valueFormat ?? numberFormat(i18n.locale));
    const tooltipShown = $derived(tooltipOptions(tooltip));
    const center = $derived(typeof centerValue === 'number' ? format(centerValue) : centerValue);

    /**
     * a value label through the chart's format
     */
    function valueLabel(label: unknown): string {
        return typeof label === 'number' ? format(label) : String(label ?? '');
    }

    /**
     * the label of a category key
     */
    function categoryLabel(key: unknown): string {
        return String(categories.config[String(key)]?.label ?? key ?? '');
    }
</script>

<ChartFrame config={categories.config} {height} polar class={className}>
    <CorePieChart>
        {#if tooltipShown}
            <ChartTooltipLayer options={{ hideLabel: true, ...tooltipShown }} {format} nameKey={categories.nameKey} />
        {/if}
        <Pie
            data={categories.rows}
            dataKey={value}
            nameKey={categories.nameKey}
            innerRadius={donut ? 60 : 0}
            strokeWidth={donut ? 5 : undefined}
            stroke={separator ? undefined : '0'}
            label={labels === true ? outsideLabel : false}
            shape={activeIndex === undefined ? undefined : sector}
        >
            {#if labels === 'inside'}
                <LabelList dataKey={categories.nameKey} class="app-chart-label-inside" stroke="none" fontSize={12} formatter={categoryLabel} />
            {/if}
            {#if donut && center !== undefined}
                <ChartCenterLabel value={center} caption={centerLabel} />
            {/if}
        </Pie>
        {#if legend}
            <ChartLegendLayer nameKey={categories.nameKey} class="app-chart-pie-legend" />
        {/if}
    </CorePieChart>
</ChartFrame>

{#snippet sector({ index, outerRadius = 0, ...props }: PieSectorShapeProps)}
    <Sector {...props} outerRadius={index === activeIndex ? outerRadius + 10 : outerRadius} />
{/snippet}

{#snippet outsideLabel(entry: PieLabelProps)}
    <Text
        x={entry.x}
        y={entry.y}
        textAnchor={entry.textAnchor}
        alignment-baseline="middle"
        class="recharts-pie-label-text app-chart-label"
        value={valueLabel(entry.value)}
    />
{/snippet}
