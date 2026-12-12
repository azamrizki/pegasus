<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { SVGAttributes } from 'svelte/elements';

    import { getSectorPath, svgAttributesOf } from '@/frontend/lib/core/chart/polar';

    /**
     * define types
     */
    interface Props extends Omit<SVGAttributes<SVGPathElement>, 'cx' | 'cy'> {
        /** a sector item may carry its data fields too: only svg props reach the path */
        [key: string]: unknown;
        cx?: number;
        cy?: number;
        innerRadius?: number;
        outerRadius?: number;
        startAngle?: number;
        endAngle?: number;
        /** rounds the four corners; px or a percentage of the ring width */
        cornerRadius?: number | string;
        forceCornerRadius?: boolean;
        cornerIsExternal?: boolean;
        ref?: SVGPathElement | null;
    }

    /**
     * define props
     *
     * recharts' Sector: a ring slice between two radii and two angles (degrees, counter-clockwise from
     * 3 o'clock), drawn only when it has an angle and its outer radius is not inside the inner one.
     */
    let {
        cx = 0,
        cy = 0,
        innerRadius = 0,
        outerRadius = 0,
        startAngle = 0,
        endAngle = 0,
        cornerRadius = 0,
        forceCornerRadius = false,
        cornerIsExternal = false,
        ref = $bindable(null),
        class: className,
        ...rest
    }: Props = $props();

    /**
     * define variable
     */
    const attributes = $derived(svgAttributesOf(rest));
    const d = $derived(getSectorPath({ cx, cy, innerRadius, outerRadius, startAngle, endAngle, cornerRadius, forceCornerRadius, cornerIsExternal }));
</script>

{#if d}
    <path bind:this={ref} {...attributes} class={['recharts-sector', className]} {d} />
{/if}
