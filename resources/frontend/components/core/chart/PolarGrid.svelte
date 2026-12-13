<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { AxisId, SvgAttributes } from '@/frontend/types/components/core/chart';

    import { svgAttributesOf } from '@/frontend/lib/core/chart/polar';
    import { getPolarContext } from '@/frontend/lib/core/chart/polarState.svelte';
    import { polarToCartesian } from '@/frontend/lib/core/chart/util';

    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props extends SvgAttributes {
        /** fallbacks when the chart has no polar box */
        cx?: number;
        cy?: number;
        innerRadius?: number;
        outerRadius?: number;
        /** angles of the radial lines; default: the angle axis ticks */
        polarAngles?: number[];
        /** radii of the rings; default: the radius axis ticks */
        polarRadius?: number[];
        gridType?: 'polygon' | 'circle';
        radialLines?: boolean;
        angleAxisId?: AxisId;
        radiusAxisId?: AxisId;
        fill?: string;
        stroke?: string;
        zIndex?: number;
        class?: string;
    }

    /**
     * define props
     *
     * Defaults are recharts' defaultPolarGridProps.
     */
    let {
        cx: cxProp,
        cy: cyProp,
        innerRadius: innerRadiusProp,
        outerRadius: outerRadiusProp,
        polarAngles: polarAnglesProp,
        polarRadius: polarRadiusProp,
        gridType = 'polygon',
        radialLines = true,
        angleAxisId = 0,
        radiusAxisId = 0,
        zIndex = -100,
        class: className,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const polar = getPolarContext();

    /**
     * define variable
     */
    const viewBox = $derived(polar.viewBox);
    const cx = $derived(viewBox?.cx ?? cxProp ?? 0);
    const cy = $derived(viewBox?.cy ?? cyProp ?? 0);
    const innerRadius = $derived(viewBox?.innerRadius ?? innerRadiusProp ?? 0);
    const outerRadius = $derived(viewBox?.outerRadius ?? outerRadiusProp ?? 0);
    const polarAngles = $derived(polarAnglesProp ?? polar.model?.angleAxes.get(angleAxisId)?.axisTicks?.map((tick) => tick.coordinate));
    const polarRadius = $derived(polarRadiusProp ?? polar.model?.radiusAxes.get(radiusAxisId)?.axisTicks?.map((tick) => tick.coordinate));

    /** what every ring and line gets (recharts spreads the grid's svg props, class included, onto each) */
    const attributes = $derived(svgAttributesOf({ cx, cy, ...rest }));
    const renderBackground = $derived(!!rest.fill && rest.fill !== 'none');

    /**
     * a ring through every angle at `radius` (recharts' getPolygonPath)
     */
    function polygonPath(radius: number, angles: number[]): string {
        let path = '';
        angles.forEach((angle, i) => {
            const point = polarToCartesian(cx, cy, radius, angle);
            path += `${i ? 'L' : 'M'} ${point.x},${point.y}`;
        });
        return `${path}Z`;
    }
</script>

{#snippet ring(radius: number, angles: number[], fill: string)}
    {#if gridType === 'circle'}
        <circle stroke="#ccc" {...attributes} {fill} class={['recharts-polar-grid-concentric-circle', className]} {cx} {cy} r={radius} />
    {:else}
        <path stroke="#ccc" {...attributes} {fill} class={['recharts-polar-grid-concentric-polygon', className]} d={polygonPath(radius, angles)} />
    {/if}
{/snippet}

{#if polarAngles && polarRadius && outerRadius > 0}
    <ZIndexLayer {zIndex}>
        <g class="recharts-polar-grid">
            {#if polarRadius.length}
                <g class="recharts-polar-grid-concentric">
                    {#if renderBackground}
                        {@render ring(Math.max(...polarRadius), polarAngles, String(rest.fill))}
                    {/if}
                    {#each polarRadius as radius, index (index)}
                        {@render ring(radius, polarAngles, 'none')}
                    {/each}
                </g>
            {/if}
            {#if polarAngles.length && radialLines}
                <g class="recharts-polar-grid-angle">
                    {#each polarAngles as angle, index (index)}
                        {@const start = polarToCartesian(cx, cy, innerRadius, angle)}
                        {@const end = polarToCartesian(cx, cy, outerRadius, angle)}
                        <line stroke="#ccc" {...attributes} class={className} x1={start.x} y1={start.y} x2={end.x} y2={end.y} />
                    {/each}
                </g>
            {/if}
        </g>
    </ZIndexLayer>
{/if}
