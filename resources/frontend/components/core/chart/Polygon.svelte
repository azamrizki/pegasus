<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { Coordinate } from '@/frontend/types/components/core/chart';
    import type { SVGAttributes } from 'svelte/elements';

    import { getPolygonPath, getRangePolygonPath } from '@/frontend/lib/core/chart/polar';

    /**
     * define types
     */
    interface Props extends Omit<SVGAttributes<SVGPathElement>, 'points'> {
        points: (Partial<Coordinate> | null)[];
        /** a second ring: the polygon becomes the band between the two */
        baseLinePoints?: (Partial<Coordinate> | null)[];
        connectNulls?: boolean;
    }

    /**
     * define props
     *
     * recharts' Polygon: a closed path through the points (split where a point is missing).
     */
    let { points, baseLinePoints, connectNulls = false, class: className, ...rest }: Props = $props();

    /**
     * define variable
     */
    const single = $derived(points.length ? getPolygonPath(points, connectNulls) : '');
    const range = $derived(baseLinePoints?.length ? getRangePolygonPath(points, baseLinePoints, connectNulls) : undefined);
    const hasStroke = $derived(!!rest.stroke && rest.stroke !== 'none');
</script>

{#if points.length}
    {#if range && baseLinePoints}
        <g class={['recharts-polygon', className]}>
            <path {...rest} fill={range.slice(-1) === 'Z' ? rest.fill : 'none'} stroke="none" d={range} />
            {#if hasStroke}
                <path {...rest} fill="none" d={single} />
                <path {...rest} fill="none" d={getPolygonPath(baseLinePoints, connectNulls)} />
            {/if}
        </g>
    {:else}
        <path {...rest} fill={single.slice(-1) === 'Z' ? rest.fill : 'none'} class={['recharts-polygon', className]} d={single} />
    {/if}
{/if}
