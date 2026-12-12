<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { AxisId, SvgAttributes } from '@/frontend/types/components/core/chart';

    import { getChartContext } from '@/frontend/lib/core/chart/context';
    import { gridCoordinates } from '@/frontend/lib/core/chart/cartesian';
    import { isNumber, toSvgAttributes } from '@/frontend/lib/core/chart/util';

    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props extends SvgAttributes {
        x?: number;
        y?: number;
        width?: number;
        height?: number;
        horizontal?: boolean | SvgAttributes;
        vertical?: boolean | SvgAttributes;
        horizontalPoints?: number[];
        verticalPoints?: number[];
        horizontalFill?: string[];
        verticalFill?: string[];
        fill?: string;
        fillOpacity?: number;
        stroke?: string;
        syncWithTicks?: boolean;
        xAxisId?: AxisId;
        yAxisId?: AxisId;
        zIndex?: number;
    }

    /**
     * define props
     *
     * Defaults are recharts' defaultCartesianGridProps.
     */
    let {
        x: xProp,
        y: yProp,
        width: widthProp,
        height: heightProp,
        horizontal = true,
        vertical = true,
        horizontalPoints: horizontalProp = [],
        verticalPoints: verticalProp = [],
        horizontalFill = [],
        verticalFill = [],
        fill = 'none',
        fillOpacity,
        stroke = '#ccc',
        syncWithTicks = false,
        xAxisId = 0,
        yAxisId = 0,
        zIndex = -100,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const chart = getChartContext();

    /**
     * define variable
     */
    const x = $derived(isNumber(xProp) ? xProp : chart.offset.left);
    const y = $derived(isNumber(yProp) ? yProp : chart.offset.top);
    const width = $derived(isNumber(widthProp) ? widthProp : chart.offset.width);
    const height = $derived(isNumber(heightProp) ? heightProp : chart.offset.height);
    const valid = $derived(width > 0 && height > 0);

    const horizontalPoints = $derived.by(() => {
        if (horizontalProp.length || !chart.model) return horizontalProp;
        return gridCoordinates(chart.model, chart.yAxis(yAxisId), chart.width, chart.height, syncWithTicks, true);
    });
    const verticalPoints = $derived.by(() => {
        if (verticalProp.length || !chart.model) return verticalProp;
        return gridCoordinates(chart.model, chart.xAxis(xAxisId), chart.width, chart.height, syncWithTicks, false);
    });

    /** svg attributes every grid line gets (recharts spreads the grid props onto each line) */
    const lineAttributes = $derived({ stroke, fill, ...toSvgAttributes(rest), x, y, width, height });
    const horizontalAttributes = $derived(typeof horizontal === 'object' ? toSvgAttributes(horizontal) : {});
    const verticalAttributes = $derived(typeof vertical === 'object' ? toSvgAttributes(vertical) : {});

    /**
     * stripes between grid lines (recharts' HorizontalStripes / VerticalStripes)
     */
    function stripes(points: number[], start: number, size: number) {
        const sorted = points.map((entry) => Math.round(entry + start - start)).sort((a, b) => a - b);
        if (start !== sorted[0]) sorted.unshift(0);
        return sorted.map((entry, i) => {
            const next = sorted[i + 1];
            return { start: entry, size: next == null ? start + size - entry : next - entry, index: i };
        });
    }
</script>

{#if valid}
    <ZIndexLayer {zIndex}>
        <g class="recharts-cartesian-grid">
            {#if fill && fill !== 'none'}
                <rect {x} {y} {width} {height} stroke="none" {fill} fill-opacity={fillOpacity} class="recharts-cartesian-grid-bg" />
            {/if}
            {#if horizontal && horizontalFill.length}
                <g class="recharts-cartesian-gridstripes-horizontal">
                    {#each stripes(horizontalPoints, y, height) as stripe (stripe.index)}
                        {#if stripe.size > 0}
                            <rect
                                y={stripe.start}
                                {x}
                                height={stripe.size}
                                {width}
                                stroke="none"
                                fill={horizontalFill[stripe.index % horizontalFill.length]}
                                fill-opacity={fillOpacity}
                                class="recharts-cartesian-grid-bg"
                            />
                        {/if}
                    {/each}
                </g>
            {/if}
            {#if vertical && verticalFill.length}
                <g class="recharts-cartesian-gridstripes-vertical">
                    {#each stripes(verticalPoints, x, width) as stripe (stripe.index)}
                        {#if stripe.size > 0}
                            <rect
                                x={stripe.start}
                                {y}
                                width={stripe.size}
                                {height}
                                stroke="none"
                                fill={verticalFill[stripe.index % verticalFill.length]}
                                fill-opacity={fillOpacity}
                                class="recharts-cartesian-grid-bg"
                            />
                        {/if}
                    {/each}
                </g>
            {/if}
            {#if horizontal && horizontalPoints.length}
                <g class="recharts-cartesian-grid-horizontal">
                    {#each horizontalPoints as entry, i (i)}
                        <line {...lineAttributes} {...horizontalAttributes} x1={x} y1={entry} x2={x + width} y2={entry} fill="none" />
                    {/each}
                </g>
            {/if}
            {#if vertical && verticalPoints.length}
                <g class="recharts-cartesian-grid-vertical">
                    {#each verticalPoints as entry, i (i)}
                        <line {...lineAttributes} {...verticalAttributes} x1={entry} y1={y} x2={entry} y2={y + height} fill="none" />
                    {/each}
                </g>
            {/if}
        </g>
    </ZIndexLayer>
{/if}
