<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { PolarAxisSettings, PolarTickProps } from '@/frontend/lib/core/chart/polar';
    import type { AxisDomain, AxisId, DataKey, PolarViewBox, ScaleType, SvgAttributes, TextAnchor } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy } from 'svelte';

    import { setLabelViewBoxContext } from '@/frontend/lib/core/chart/context';
    import { svgAttributesOf } from '@/frontend/lib/core/chart/polar';
    import { getPolarContext } from '@/frontend/lib/core/chart/polarState.svelte';
    import { live, polarToCartesian } from '@/frontend/lib/core/chart/util';

    import Label from './Label.svelte';
    import Text from './Text.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props extends SvgAttributes {
        dataKey?: DataKey;
        type?: 'number' | 'category' | 'auto';
        radiusAxisId?: AxisId;
        domain?: AxisDomain;
        allowDataOverflow?: boolean;
        allowDecimals?: boolean;
        allowDuplicatedCategory?: boolean;
        includeHidden?: boolean;
        reversed?: boolean;
        scale?: ScaleType;
        tickCount?: number;
        ticks?: unknown[];
        niceTicks?: 'auto' | 'none' | 'adaptive' | 'snap125';
        name?: string;
        /** direction of the axis, in degrees */
        angle?: number;
        orientation?: 'left' | 'right' | 'middle';
        axisLine?: boolean | SvgAttributes;
        tickLine?: boolean | SvgAttributes;
        tick?: boolean | SvgAttributes | Snippet<[PolarTickProps]>;
        tickFormatter?: (value: any, index: number) => string;
        stroke?: string;
        /** a text label (or put <Label> children inside the axis) */
        label?: string | number;
        zIndex?: number;
        class?: string;
        /** Label children, placed against the axis' polar box */
        children?: Snippet;
    }

    /**
     * define props
     *
     * Defaults are recharts' defaultPolarRadiusAxisProps.
     */
    let {
        dataKey,
        type = 'auto',
        radiusAxisId = 0,
        domain,
        allowDataOverflow = false,
        allowDecimals = false,
        allowDuplicatedCategory = true,
        includeHidden = false,
        reversed = false,
        scale = 'auto',
        tickCount = 5,
        ticks: ticksProp,
        niceTicks = 'auto',
        name,
        angle = 0,
        orientation = 'right',
        axisLine = true,
        tick = true,
        tickFormatter,
        stroke = '#ccc',
        label,
        zIndex = 500,
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const polar = getPolarContext();
    const settings: PolarAxisSettings = $derived({
        id: radiusAxisId,
        axisType: 'radiusAxis',
        allowDataOverflow,
        allowDecimals,
        allowDuplicatedCategory,
        dataKey,
        domain,
        includeHidden,
        name,
        reversed,
        scale,
        tickCount,
        ticks: ticksProp,
        type,
        niceTicks,
    });
    onDestroy(polar.addAxis(live(() => settings)));

    /**
     * define variable
     */
    const viewBox = $derived(polar.viewBox);
    const axis = $derived(polar.model?.radiusAxes.get(radiusAxisId));
    const ticks = $derived(axis?.axisTicks);
    const cx = $derived(viewBox?.cx ?? 0);
    const cy = $derived(viewBox?.cy ?? 0);
    const visible = $derived(!!viewBox && !!ticks?.length && !!axis?.scale);

    /** the box a Label child is placed against: the axis from its first to its last tick */
    const labelBox: PolarViewBox | undefined = $derived.by(() => {
        if (!visible || !ticks) return undefined;
        const coordinates = ticks.map((entry) => entry.coordinate || 0);
        return { cx, cy, startAngle: angle, endAngle: angle, innerRadius: Math.min(...coordinates) || 0, outerRadius: Math.max(...coordinates) || 0, clockWise: false };
    });
    setLabelViewBoxContext(() => labelBox);

    /** the axis' own svg props (recharts drops angle, stroke and tick from them) */
    const axisAttributes = $derived(svgAttributesOf({ ...rest, cx, cy, name, orientation }));
    const customTick = $derived(typeof tick === 'object' ? svgAttributesOf(tick) : {});
    const tickClass = $derived(typeof tick === 'object' && typeof tick.className === 'string' ? tick.className : undefined);
    const textAnchor: TextAnchor = $derived(orientation === 'left' ? 'end' : orientation === 'right' ? 'start' : 'middle');

    /** the axis line, from the innermost to the outermost tick */
    const line = $derived.by(() => {
        if (!ticks) return undefined;
        const extent = ticks.reduce((result, entry) => [Math.min(result[0], entry.coordinate), Math.max(result[1], entry.coordinate)], [Infinity, -Infinity]);
        const p0 = polarToCartesian(cx, cy, extent[0], angle);
        const p1 = polarToCartesian(cx, cy, extent[1], angle);
        return { ...svgAttributesOf({ ...rest, cx, cy, stroke, name, orientation }), fill: 'none', ...(typeof axisLine === 'object' ? svgAttributesOf(axisLine) : {}), x1: p0.x, y1: p0.y, x2: p1.x, y2: p1.y };
    });
</script>

{#if visible && ticks}
    <ZIndexLayer {zIndex}>
        <g class={['recharts-layer recharts-polar-radius-axis radiusAxis', className]}>
            {#if axisLine && line}
                <line class="recharts-polar-radius-axis-line" {...line} />
            {/if}
            {#if tick}
                <g class="recharts-layer recharts-polar-radius-axis-ticks">
                    {#each ticks as entry, index (entry.coordinate)}
                        {@const coord = polarToCartesian(cx, cy, entry.coordinate, angle)}
                        {@const props = { textAnchor, ...axisAttributes, stroke: 'none', fill: stroke, ...customTick, index, ...coord, payload: entry } as PolarTickProps}
                        <g class={['recharts-layer recharts-polar-radius-axis-tick', tickClass]}>
                            {#if typeof tick === 'function'}
                                {@render tick({ ...props, transform: `rotate(${90 - angle}, ${coord.x}, ${coord.y})` })}
                            {:else}
                                <Text
                                    {...axisAttributes}
                                    stroke="none"
                                    {...customTick}
                                    x={coord.x}
                                    y={coord.y}
                                    angle={90 - angle}
                                    fill={props.fill}
                                    textAnchor={props.textAnchor}
                                    class="recharts-polar-radius-axis-tick-value"
                                    value={tickFormatter ? tickFormatter(entry.value, index) : entry.value}
                                />
                            {/if}
                        </g>
                    {/each}
                </g>
            {/if}
        </g>
    </ZIndexLayer>
{/if}
{#if visible}
    {#if label != null && label !== ''}
        <Label value={label} />
    {/if}
    {@render children?.()}
{/if}
