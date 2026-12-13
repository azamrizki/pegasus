<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { Coordinate, CurvePoint, CurveType } from '@/frontend/types/components/core/chart';
    import type { SVGAttributes } from 'svelte/elements';

    import { getCurvePath } from '@/frontend/lib/core/chart/util';

    /**
     * define types
     */
    interface Props extends Omit<SVGAttributes<SVGPathElement>, 'type' | 'points'> {
        type?: CurveType;
        points: (CurvePoint | Partial<Coordinate> | null)[];
        /** closes the path into an area down to a number or along a second line */
        baseLine?: number | ({ x?: number | null; y?: number | null } | null)[];
        layout?: string;
        connectNulls?: boolean;
        ref?: SVGPathElement | null;
    }

    /**
     * define props
     *
     * recharts' Curve: a d3 line (or area) through the points.
     */
    let { type = 'linear', points, baseLine, layout, connectNulls = false, ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define variable
     */
    const d = $derived(points.length ? getCurvePath({ type, points, baseLine, layout, connectNulls }) : null);
</script>

{#if d}
    <path bind:this={ref} {...rest} class={['recharts-curve', className]} {d} />
{/if}
