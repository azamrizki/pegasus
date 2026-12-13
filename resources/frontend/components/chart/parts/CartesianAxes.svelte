<!--
@component
CartesianAxes — grid and axes of the cartesian chart components. `layout="vertical"` (horizontal bars) puts the
category axis on the left and the value axis at the bottom. Internal to `components/chart`.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChartAxisOptions, ChartValueFormat } from '@/frontend/types/components/chart';

    import { CartesianGrid, XAxis, YAxis } from '@/frontend/components/core/chart';

    /**
     * define types
     */
    interface Props {
        x: string;
        layout?: 'horizontal' | 'vertical';
        grid?: boolean;
        /** the category axis */
        xAxis?: boolean;
        xFormat?: (value: unknown) => string;
        /** the value axis */
        yAxis?: boolean | ChartAxisOptions;
        /** a second value axis on the right, for the series with `axis: 'right'` */
        rightAxis?: boolean | ChartAxisOptions;
        format: ChartValueFormat;
        /** 0..1 values of an expanded stack: ticks as percentages */
        percent?: boolean;
    }

    /**
     * define props
     */
    let { x, layout = 'horizontal', grid = true, xAxis = true, xFormat, yAxis = false, rightAxis = false, format, percent = false }: Props = $props();

    /**
     * define variable
     */
    const left = $derived(axisOptions(yAxis));
    const right = $derived(axisOptions(rightAxis));

    /**
     * the options of an axis prop, or null when it is hidden
     */
    function axisOptions(axis: boolean | ChartAxisOptions): ChartAxisOptions | null {
        if (axis === false) return null;
        return axis === true ? {} : axis;
    }

    /**
     * a category tick as text
     */
    function categoryTick(value: unknown): string {
        return xFormat ? xFormat(value) : String(value);
    }

    /**
     * a value tick through the chart's format
     */
    function valueTick(value: unknown): string {
        const number = Number(value);
        if (percent) return `${Math.round(number * 100)}%`;
        return Number.isFinite(number) ? format(number) : String(value);
    }
</script>

{#if layout === 'vertical'}
    {#if grid}
        <CartesianGrid horizontal={false} />
    {/if}
    <YAxis dataKey={x} type="category" tickLine={false} tickMargin={10} axisLine={false} tickFormatter={categoryTick} hide={!xAxis} />
    <XAxis type="number" tickLine={false} axisLine={false} tickFormatter={valueTick} allowDecimals={left?.decimals ?? true} hide={!left} />
{:else}
    {#if grid}
        <CartesianGrid vertical={false} />
    {/if}
    <XAxis dataKey={x} tickLine={false} axisLine={false} tickMargin={8} minTickGap={24} tickFormatter={categoryTick} hide={!xAxis} />
    {#if left}
        <YAxis yAxisId="left" tickLine={false} axisLine={false} width={left.width ?? 40} allowDecimals={left.decimals ?? true} tickFormatter={valueTick} />
    {:else}
        <YAxis yAxisId="left" hide />
    {/if}
    {#if right}
        <YAxis yAxisId="right" orientation="right" tickLine={false} axisLine={false} width={right.width ?? 48} allowDecimals={right.decimals ?? true} tickFormatter={valueTick} />
    {/if}
{/if}
