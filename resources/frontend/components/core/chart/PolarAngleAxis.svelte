<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { PolarAxisSettings, PolarTickProps } from '@/frontend/lib/core/chart/polar';
    import type { AxisDomain, AxisId, DataKey, ScaleType, SvgAttributes, TextAnchor, TickItem, VerticalAnchor } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy } from 'svelte';

    import { svgAttributesOf } from '@/frontend/lib/core/chart/polar';
    import { getPolarContext } from '@/frontend/lib/core/chart/polarState.svelte';
    import { live, polarToCartesian } from '@/frontend/lib/core/chart/util';

    import Dot from './Dot.svelte';
    import Polygon from './Polygon.svelte';
    import Text from './Text.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props extends SvgAttributes {
        dataKey?: DataKey;
        type?: 'number' | 'category' | 'auto';
        angleAxisId?: AxisId;
        domain?: AxisDomain;
        allowDecimals?: boolean;
        reversed?: boolean;
        scale?: ScaleType;
        tickCount?: number;
        ticks?: unknown[];
        niceTicks?: 'auto' | 'none' | 'adaptive' | 'snap125';
        name?: string;
        axisLine?: boolean | SvgAttributes;
        axisLineType?: 'polygon' | 'circle';
        tickLine?: boolean | SvgAttributes;
        tick?: boolean | SvgAttributes | Snippet<[PolarTickProps]>;
        tickSize?: number;
        tickFormatter?: (value: any, index: number) => string;
        orientation?: 'inner' | 'outer';
        stroke?: string;
        zIndex?: number;
        class?: string;
    }

    /**
     * define props
     *
     * Defaults are recharts' defaultPolarAngleAxisProps.
     */
    let {
        dataKey,
        type = 'auto',
        angleAxisId = 0,
        domain,
        allowDecimals = false,
        reversed = false,
        scale = 'auto',
        tickCount,
        ticks: ticksProp,
        niceTicks = 'auto',
        name,
        axisLine = true,
        axisLineType = 'polygon',
        tickLine = true,
        tick = true,
        tickSize = 8,
        tickFormatter,
        orientation = 'outer',
        stroke,
        zIndex = 500,
        class: className,
        ...rest
    }: Props = $props();

    /**
     * define injection
     *
     * recharts ignores allowDuplicatedCategory on this axis (always false).
     */
    const polar = getPolarContext();
    const settings: PolarAxisSettings = $derived({
        id: angleAxisId,
        axisType: 'angleAxis',
        allowDataOverflow: false,
        allowDecimals,
        allowDuplicatedCategory: false,
        dataKey,
        domain,
        includeHidden: false,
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
    const COS_45 = Math.cos(Math.PI / 4);
    const viewBox = $derived(polar.viewBox);
    const axis = $derived(polar.model?.angleAxes.get(angleAxisId));

    /** axis ticks, without the duplicate where 0° and 360° meet (recharts' selectPolarAngleAxisTicks) */
    const ticks = $derived.by(() => {
        const all = axis?.axisTicks;
        if (!all) return undefined;
        const unique = new Map<number, TickItem>();
        for (const entry of all) {
            const key = (entry.coordinate + 360) % 360;
            if (!unique.has(key)) unique.set(key, entry);
        }
        return Array.from(unique.values());
    });
    const radius = $derived(viewBox?.outerRadius ?? 0);
    const cx = $derived(viewBox?.cx ?? 0);
    const cy = $derived(viewBox?.cy ?? 0);

    /** the axis' own svg props, spread onto its line, tick lines and labels */
    const axisAttributes = $derived(svgAttributesOf({ ...rest, cx, cy, stroke, name, orientation }));
    const lineAttributes = $derived({ ...axisAttributes, fill: 'none', ...(typeof axisLine === 'object' ? svgAttributesOf(axisLine) : {}) });
    const tickLineAttributes = $derived({ ...axisAttributes, fill: 'none', ...(typeof tickLine === 'object' ? svgAttributesOf(tickLine) : {}) });
    const customTick = $derived(typeof tick === 'object' ? svgAttributesOf(tick) : {});
    const tickClass = $derived(typeof tick === 'object' && typeof tick.className === 'string' ? tick.className : undefined);

    /**
     * tick line from the ring outwards (or inwards); its outer end is where the label goes
     */
    function tickLineCoord(entry: TickItem) {
        const p1 = polarToCartesian(cx, cy, radius, entry.coordinate);
        const p2 = polarToCartesian(cx, cy, radius + (orientation === 'inner' ? -1 : 1) * (tickSize || 8), entry.coordinate);
        return { x1: p1.x, y1: p1.y, x2: p2.x, y2: p2.y };
    }

    /**
     * text-anchor of a tick: away from the center horizontally
     */
    function textAnchorOf(entry: TickItem): TextAnchor {
        const cos = Math.cos((-entry.coordinate * Math.PI) / 180);
        if (cos > 1e-5) return orientation === 'outer' ? 'start' : 'end';
        if (cos < -1e-5) return orientation === 'outer' ? 'end' : 'start';
        return 'middle';
    }

    /**
     * vertical anchor of a tick: hang below the bottom, sit above the top
     */
    function verticalAnchorOf(entry: TickItem): VerticalAnchor {
        const cos = Math.cos((-entry.coordinate * Math.PI) / 180);
        const sin = Math.sin((-entry.coordinate * Math.PI) / 180);
        if (Math.abs(cos) <= COS_45) return sin > 0 ? 'start' : 'end';
        return 'middle';
    }

    /**
     * props a tick label (or tick snippet) gets
     */
    function tickProps(entry: TickItem, index: number): PolarTickProps {
        const coord = tickLineCoord(entry);
        return {
            ...axisAttributes,
            textAnchor: textAnchorOf(entry),
            verticalAnchor: verticalAnchorOf(entry),
            stroke: 'none',
            fill: stroke,
            ...customTick,
            index,
            payload: entry,
            x: coord.x2,
            y: coord.y2,
        };
    }
</script>

{#if viewBox && ticks?.length && axis?.scale}
    <ZIndexLayer {zIndex}>
        <g class={['recharts-layer recharts-polar-angle-axis angleAxis', className]}>
            {#if axisLine}
                {#if axisLineType === 'circle'}
                    <Dot {...lineAttributes} class="recharts-polar-angle-axis-line" {cx} {cy} r={radius} />
                {:else}
                    <Polygon {...lineAttributes} class="recharts-polar-angle-axis-line" points={ticks.map((entry) => polarToCartesian(cx, cy, radius, entry.coordinate))} />
                {/if}
            {/if}
            <g class="recharts-layer recharts-polar-angle-axis-ticks">
                {#each ticks as entry, index (entry.coordinate)}
                    {@const props = tickProps(entry, index)}
                    <g class={['recharts-layer recharts-polar-angle-axis-tick', tickClass]}>
                        {#if tickLine}
                            <line class="recharts-polar-angle-axis-tick-line" {...tickLineAttributes} {...tickLineCoord(entry)} />
                        {/if}
                        {#if typeof tick === 'function'}
                            {@render tick(props)}
                        {:else if tick}
                            <Text
                                {...axisAttributes}
                                stroke="none"
                                {...customTick}
                                x={props.x}
                                y={props.y}
                                fill={props.fill}
                                textAnchor={props.textAnchor}
                                verticalAnchor={props.verticalAnchor}
                                class="recharts-polar-angle-axis-tick-value"
                                value={tickFormatter ? tickFormatter(entry.value, index) : entry.value}
                            />
                        {/if}
                    </g>
                {/each}
            </g>
        </g>
    </ZIndexLayer>
{/if}
