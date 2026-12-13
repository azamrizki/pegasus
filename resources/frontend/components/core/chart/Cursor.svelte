<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { Coordinate, CursorProps, SvgAttributes, TooltipPayloadEntry } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { getChartContext } from '@/frontend/lib/core/chart/context';
    import { getBandSizeOfAxis, getCurvePath, toSvgAttributes } from '@/frontend/lib/core/chart/util';

    import Rectangle from './Rectangle.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props {
        cursor: boolean | SvgAttributes | Snippet<[CursorProps]>;
        coordinate: Coordinate | undefined;
        payload: TooltipPayloadEntry[];
        index: string | null;
        zIndex?: number;
    }

    /**
     * define props
     *
     * recharts' Cursor: the highlight behind (bars) or line through (lines, areas) the active point.
     */
    let { cursor, coordinate, payload, index, zIndex }: Props = $props();

    /**
     * define injection
     */
    const chart = getChartContext();

    /**
     * define variable
     */
    const bandSize = $derived(getBandSizeOfAxis(chart.model?.tooltipAxis?.scale, chart.tooltipTicks) ?? 0);
    const custom = $derived(typeof cursor === 'object' ? toSvgAttributes(cursor) : {});
    const extraClass = $derived(typeof cursor === 'object' && typeof cursor.className === 'string' ? cursor.className : undefined);
    const className = $derived(['recharts-tooltip-cursor', extraClass].filter(Boolean).join(' '));
    const isBar = $derived(chart.chartName === 'BarChart');

    /** cursor geometry (recharts' getCursorRectangle / getCursorPoints) */
    const rectangle = $derived.by(() => {
        if (!coordinate) return undefined;
        const { offset, layout } = chart;
        const half = bandSize / 2;
        return {
            stroke: 'none',
            fill: '#ccc',
            x: layout === 'horizontal' ? coordinate.x - half : offset.left + 0.5,
            y: layout === 'horizontal' ? offset.top + 0.5 : coordinate.y - half,
            width: layout === 'horizontal' ? bandSize : offset.width - 1,
            height: layout === 'horizontal' ? offset.height - 1 : bandSize,
        };
    });
    const points = $derived.by((): Coordinate[] | undefined => {
        if (!coordinate) return undefined;
        const { offset, layout } = chart;
        if (layout === 'horizontal') {
            return [
                { x: coordinate.x, y: offset.top },
                { x: coordinate.x, y: offset.top + offset.height },
            ];
        }
        if (layout === 'vertical') {
            return [
                { x: offset.left, y: coordinate.y },
                { x: offset.left + offset.width, y: coordinate.y },
            ];
        }
        return undefined;
    });
    const visible = $derived(!!cursor && !!coordinate && chart.tooltipEventType === 'axis' && (isBar ? !!rectangle : !!points));
</script>

{#if visible}
    <ZIndexLayer zIndex={zIndex ?? (isBar ? 200 : 1100)}>
        {#if typeof cursor === 'function'}
            {@render cursor({ ...(isBar ? rectangle : { points }), payload, payloadIndex: index, class: className })}
        {:else if isBar && rectangle}
            <Rectangle pointer-events="none" {...rectangle} {...custom} class={className} />
        {:else if points}
            <path stroke="#ccc" pointer-events="none" {...custom} class="recharts-curve {className}" d={getCurvePath({ points })} />
        {/if}
    </ZIndexLayer>
{/if}
