<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { AxisId, CartesianAxisProps, CartesianAxisSettings } from '@/frontend/types/components/core/chart';

    import { onDestroy } from 'svelte';

    import { getChartContext, setLabelViewBoxContext } from '@/frontend/lib/core/chart/context';
    import { live } from '@/frontend/lib/core/chart/util';

    import CartesianAxis from './CartesianAxis.svelte';
    import Label from './Label.svelte';

    /**
     * define types
     */
    interface Props extends CartesianAxisProps {
        yAxisId?: AxisId;
        orientation?: 'left' | 'right';
        width?: number;
        padding?: { top?: number; bottom?: number } | 'gap' | 'no-gap';
    }

    /**
     * define props
     *
     * Defaults are recharts' yAxisDefaultProps.
     */
    let {
        yAxisId = 0,
        dataKey,
        type = 'number',
        domain,
        allowDataOverflow = false,
        allowDecimals = true,
        allowDuplicatedCategory = true,
        includeHidden = false,
        hide = false,
        name,
        unit,
        scale = 'auto',
        reversed = false,
        mirror = false,
        ticks,
        tickCount = 5,
        tickFormatter,
        interval = 'preserveEnd',
        minTickGap = 5,
        angle = 0,
        niceTicks = 'auto',
        orientation = 'left',
        width = 60,
        padding = { top: 0, bottom: 0 },
        axisLine = true,
        tickLine = true,
        tick = true,
        tickSize = 6,
        tickMargin = 2,
        stroke = '#666',
        textAnchor,
        label,
        zIndex = 500,
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const chart = getChartContext();
    const settings: CartesianAxisSettings = $derived({
        id: yAxisId,
        axisType: 'yAxis',
        allowDataOverflow,
        allowDecimals,
        allowDuplicatedCategory,
        angle,
        dataKey,
        domain,
        hide,
        includeHidden,
        interval,
        minTickGap,
        mirror,
        name,
        orientation,
        padding,
        reversed,
        scale,
        tick,
        tickCount,
        tickFormatter,
        ticks,
        type,
        unit,
        niceTicks,
        height: 0,
        width,
    });
    onDestroy(chart.addAxis(live(() => settings)));

    const model = $derived(chart.yAxis(yAxisId));
    setLabelViewBoxContext(() => (model ? { x: model.x, y: model.y, width: model.width, height: model.height } : undefined));
</script>

<CartesianAxis
    axisType="yAxis"
    {model}
    viewBox={{ x: 0, y: 0, width: chart.width, height: chart.height }}
    {orientation}
    {mirror}
    {hide}
    {axisLine}
    {tickLine}
    {tick}
    {tickSize}
    {tickMargin}
    {stroke}
    {minTickGap}
    {interval}
    {tickFormatter}
    {unit}
    {angle}
    {textAnchor}
    {zIndex}
    class={className}
    attributes={rest}
/>
{#if !hide && model}
    {#if label != null}
        <Label value={label} />
    {/if}
    {@render children?.()}
{/if}
