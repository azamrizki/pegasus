<!--
@component
ChartTooltipLayer — the tooltip of the chart components: shadcn's ChartTooltipContent with the chart's value format.
Rendered inside a core chart root (AreaChart, PieChart, ...). Internal to `components/chart`.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChartTooltipFormatterProps } from '@/frontend/components/ui/chart';
    import type { ChartTooltipOptions, ChartValueFormat } from '@/frontend/types/components/chart';

    import { getChartConfig, getPayloadConfigFromPayload } from '@/frontend/lib/ui/chart/context';

    import { ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        options: ChartTooltipOptions;
        format: ChartValueFormat;
        /** row field naming the category of a pie / radial row */
        nameKey?: string;
        /** row field holding the x value, for the label of a single nested row */
        labelKey?: string;
        /** true when the chart draws one series: a line or dashed marker then nests the label in the row, like shadcn */
        single?: boolean;
    }

    /**
     * define props
     */
    let { options, format, nameKey, labelKey, single = false }: Props = $props();

    /**
     * define injection
     */
    const config = getChartConfig();

    /**
     * define variable
     */
    const indicator = $derived(options.indicator ?? 'dot');
    const nestLabel = $derived(single && indicator !== 'dot' && !options.hideLabel);

    /**
     * the x value as tooltip title
     */
    function labelOf(label: unknown): string {
        return options.labelFormat ? options.labelFormat(label) : String(label ?? '');
    }

    /**
     * the hovered row's x value, for the nested label
     */
    function rowLabel(row: unknown): string {
        if (!labelKey || typeof row !== 'object' || row === null) return '';
        return labelOf((row as Record<string, unknown>)[labelKey]);
    }

    /**
     * a numeric tooltip value through the chart's format, anything else as text
     */
    function valueOf(value: unknown): string {
        return typeof value === 'number' ? format(value) : String(value);
    }
</script>

<ChartTooltip cursor={options.cursor ?? false}>
    {#snippet content(props)}
        <ChartTooltipContent
            {...props}
            {indicator}
            {nameKey}
            hideLabel={options.hideLabel}
            hideIndicator={options.hideIndicator}
            labelFormatter={options.labelFormat ? labelOf : undefined}
            formatter={row}
        />
    {/snippet}
</ChartTooltip>

{#snippet row({ value, item }: ChartTooltipFormatterProps)}
    {@const itemConfig = getPayloadConfigFromPayload(config(), item, `${nameKey ?? item.name ?? item.dataKey ?? 'value'}`)}
    {@const color = item.payload?.fill ?? item.color}
    {#if itemConfig?.icon}
        {#if typeof itemConfig.icon === 'string'}
            <Icon name={itemConfig.icon} />
        {:else}
            <itemConfig.icon />
        {/if}
    {:else if !options.hideIndicator}
        <div
            class="ui-chart-tooltip-indicator"
            data-indicator={indicator}
            data-nest-label={nestLabel ? '' : undefined}
            style:--color-bg={color}
            style:--color-border={color}
        ></div>
    {/if}
    <div class="ui-chart-tooltip-row" data-nest-label={nestLabel ? '' : undefined}>
        <div class="ui-chart-tooltip-series">
            {#if nestLabel}
                <div class="ui-chart-tooltip-label">{rowLabel(item.payload)}</div>
            {/if}
            <span class="ui-chart-tooltip-name">{itemConfig?.label ?? item.name}</span>
        </div>
        <span class="ui-chart-tooltip-value">{valueOf(value)}</span>
    </div>
{/snippet}
