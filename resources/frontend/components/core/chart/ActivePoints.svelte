<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { CurvePoint, DataKey, ItemDot } from '@/frontend/types/components/core/chart';

    import { getChartContext } from '@/frontend/lib/core/chart/context';
    import { toSvgAttributes } from '@/frontend/lib/core/chart/util';

    import Dot from './Dot.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props {
        points: CurvePoint[] | undefined;
        mainColor: string | undefined;
        activeDot: ItemDot;
        dataKey: DataKey | undefined;
        zIndex?: number;
    }

    /**
     * define props
     *
     * recharts' ActivePoints: the bigger dot on the point the tooltip shows.
     */
    let { points, mainColor, activeDot, dataKey, zIndex = 1200 }: Props = $props();

    /**
     * define injection
     */
    const chart = getChartContext();

    /**
     * define variable
     */
    const point = $derived.by(() => {
        const active = chart.activeDataPoints;
        if (!points || !active) return undefined;
        return points.find((entry) => active.includes(entry.payload));
    });
    const dotProps = $derived.by(() => {
        if (!point || point.x == null || point.y == null) return undefined;
        return {
            index: Number(chart.activeIndex),
            dataKey,
            cx: point.x,
            cy: point.y,
            r: 4,
            fill: mainColor ?? 'none',
            strokeWidth: 2,
            stroke: '#fff',
            payload: point.payload,
            value: point.value,
            ...(typeof activeDot === 'object' ? activeDot : {}),
        };
    });
    /** what goes onto the circle: the svg attributes only */
    const dotAttributes = $derived.by(() => {
        if (!dotProps) return {};
        const { index: _index, dataKey: _dataKey, payload: _payload, value: _value, cx: _cx, cy: _cy, r: _r, ...attributes } = dotProps;
        return toSvgAttributes(attributes);
    });
</script>

{#if activeDot !== false && dotProps}
    <ZIndexLayer {zIndex}>
        <g class="recharts-layer recharts-active-dot">
            {#if typeof activeDot === 'function'}
                {@render activeDot(dotProps)}
            {:else}
                <Dot {...dotAttributes} cx={dotProps.cx} cy={dotProps.cy} r={dotProps.r as number} />
            {/if}
        </g>
    </ZIndexLayer>
{/if}
