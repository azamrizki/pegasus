<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { RadarPoint, RadarShapeProps } from '@/frontend/lib/core/chart/polar';
    import type { AnimationActive, AnimationEasing, AxisId, CurvePoint, DataKey, DotProps, GraphicalItemSettings, ItemDot, ItemLabel, LabelListEntry, SvgAttributes } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy } from 'svelte';

    import { ChartAnimation } from '@/frontend/lib/core/chart/animation.svelte';
    import { getChartContext, setLabelListContext } from '@/frontend/lib/core/chart/context';
    import { computeRadarPoints, svgAttributesOf } from '@/frontend/lib/core/chart/polar';
    import { getPolarContext } from '@/frontend/lib/core/chart/polarState.svelte';
    import { getTooltipNameProp, interpolate, live } from '@/frontend/lib/core/chart/util';

    import ActivePoints from './ActivePoints.svelte';
    import Dot from './Dot.svelte';
    import LabelList from './LabelList.svelte';
    import Polygon from './Polygon.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props extends SvgAttributes {
        dataKey: DataKey;
        name?: string;
        angleAxisId?: AxisId;
        radiusAxisId?: AxisId;
        fill?: string;
        stroke?: string;
        strokeWidth?: number | string;
        fillOpacity?: number | string;
        hide?: boolean;
        legendType?: string;
        tooltipType?: string;
        connectNulls?: boolean;
        /** a dot on every vertex: true, extra attributes, or a snippet */
        dot?: ItemDot;
        /** the dot on the vertex the tooltip shows */
        activeDot?: ItemDot;
        label?: ItemLabel;
        /** custom polygon */
        shape?: Snippet<[RadarShapeProps]>;
        isAnimationActive?: AnimationActive;
        animationBegin?: number;
        animationDuration?: number;
        animationEasing?: AnimationEasing;
        zIndex?: number;
        class?: string;
        /** LabelList children */
        children?: Snippet;
    }

    /**
     * define props
     *
     * Defaults are recharts' defaultRadarProps.
     */
    let {
        dataKey,
        name,
        angleAxisId = 0,
        radiusAxisId = 0,
        fill,
        stroke,
        strokeWidth,
        fillOpacity,
        hide = false,
        legendType = 'rect',
        tooltipType,
        connectNulls = false,
        dot = false,
        activeDot = true,
        label = false,
        shape,
        isAnimationActive = 'auto',
        animationBegin = 0,
        animationDuration = 1500,
        animationEasing = 'ease',
        zIndex = 100,
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const chart = getChartContext();
    const polar = getPolarContext();
    const uid = $props.id();
    const id = `recharts-radar-${uid}`;

    /**
     * define variable
     */
    /** legend and tooltip color: the stroke, unless there is none */
    const mainColor = $derived(stroke && stroke !== 'none' ? stroke : fill);

    const settings: GraphicalItemSettings = $derived({
        id,
        type: 'radar',
        dataKey,
        data: undefined,
        hide,
        xAxisId: 0,
        yAxisId: 0,
        angleAxisId,
        radiusAxisId,
        stackId: undefined,
        barSize: undefined,
        maxBarSize: undefined,
        minPointSize: 0,
        baseValue: undefined,
        connectNulls,
        hasCustomShape: !!shape,
        legendPayload: [
            {
                inactive: hide,
                dataKey,
                type: legendType,
                color: mainColor,
                value: getTooltipNameProp(name, dataKey),
                payload: { dataKey, name, fill, stroke, strokeWidth, fillOpacity, legendType, hide },
            },
        ],
        tooltip: {
            dataDefinedOnItem: undefined,
            getPosition: () => undefined,
            settings: { stroke, strokeWidth, fill, nameKey: undefined, dataKey, name: getTooltipNameProp(name, dataKey), hide, type: tooltipType, color: mainColor, unit: '', graphicalItemId: id },
        },
    });
    onDestroy(chart.addItem(live(() => settings)));

    const geometry = $derived(polar.model && !hide ? computeRadarPoints(polar.model, angleAxisId, radiusAxisId, chart.data, dataKey) : undefined);
    const points = $derived(geometry?.points);

    const animation = new ChartAnimation<RadarPoint[] | undefined>(() => ({ isAnimationActive, animationBegin, animationDuration, animationEasing }));

    /** the vertices to draw this frame: they grow out of the center, or morph from the previous shape */
    const step = $derived.by(() => {
        const { from, t } = animation.frame(points);
        if (!points || !geometry || t === 1) return { points, baseLinePoints: geometry?.baseLinePoints, t };
        const factor = from ? from.length / points.length : 1;
        const move = (entry: RadarPoint, index: number) => {
            const prev = from?.[Math.floor(index * factor)];
            if (prev) return { ...entry, x: interpolate(prev.x, entry.x, t), y: interpolate(prev.y, entry.y, t) };
            return { ...entry, x: interpolate(entry.cx, entry.x, t), y: interpolate(entry.cy, entry.y, t) };
        };
        return { points: points.map(move), baseLinePoints: geometry.baseLinePoints.map((entry) => ({ ...entry, x: interpolate(entry.cx, entry.x, t), y: interpolate(entry.cy, entry.y, t) })), t };
    });

    /** the Radar's own svg props (recharts' svgPropertiesAndEvents on the polygon and dots) */
    const baseProps = $derived({ ...rest, fill, stroke, strokeWidth, fillOpacity, name });
    const polygonAttributes = $derived(svgAttributesOf(baseProps));
    const dotAttributes = $derived(typeof dot === 'object' ? svgAttributesOf(dot) : {});
    /** recharts' default dot radius 3, unless the dot props give one */
    const dotRadius = $derived(typeof dot === 'object' && dot.r != null ? Number(dot.r) : 3);
    const dotClass = $derived(['recharts-radar-dot', typeof dot === 'object' && typeof dot.className === 'string' ? dot.className : undefined].filter(Boolean).join(' '));

    /** cartesian label boxes on every vertex, while the shape is at rest */
    const labelEntries: LabelListEntry[] | undefined = $derived(
        step.t === 1
            ? points?.map((point) => {
                  const viewBox = { x: point.x, y: point.y, width: 0, height: 0 };
                  return { ...viewBox, value: point.value ?? '', payload: point.payload, parentViewBox: undefined, viewBox, fill: undefined };
              })
            : undefined,
    );
    setLabelListContext(() => labelEntries);

    /** vertices in the shape ActivePoints expects */
    const activePoints: CurvePoint[] | undefined = $derived(points?.map((point) => ({ x: point.x, y: point.y, value: point.value, payload: point.payload })));

    /**
     * props a custom dot snippet gets
     */
    function dotProps(point: RadarPoint, index: number): DotProps {
        return { r: 3, ...baseProps, ...(typeof dot === 'object' ? dot : {}), index, cx: point.x, cy: point.y, dataKey, value: point.value, payload: point.payload, points: step.points };
    }

    /**
     * define effect
     *
     * Start a new run whenever the vertices change; the clock only writes its state from animation frames.
     */
    $effect(() => animation.track(points));
    onDestroy(() => animation.destroy());
</script>

{#if !hide && step.points}
    <ZIndexLayer {zIndex}>
        <g class={['recharts-layer recharts-radar', className]}>
            <g class="recharts-layer recharts-radar-polygon">
                {#if shape}
                    {@render shape({ ...baseProps, points: step.points, baseLinePoints: geometry?.isRange ? step.baseLinePoints : undefined, isRange: !!geometry?.isRange })}
                {:else}
                    <Polygon {...polygonAttributes} points={step.points} baseLinePoints={geometry?.isRange ? step.baseLinePoints : undefined} {connectNulls} />
                {/if}
                {#if dot || step.points.length === 1}
                    <ZIndexLayer zIndex={600}>
                        <g class="recharts-layer recharts-radar-dots">
                            {#each step.points as point, index (index)}
                                {#if typeof dot === 'function'}
                                    {@render dot(dotProps(point, index))}
                                {:else}
                                    <Dot {...polygonAttributes} {...dotAttributes} r={dotRadius} cx={point.x} cy={point.y} class={dotClass} />
                                {/if}
                            {/each}
                        </g>
                    </ZIndexLayer>
                {/if}
            </g>
        </g>
        <ActivePoints points={activePoints} {mainColor} {activeDot} {dataKey} />
    </ZIndexLayer>
{/if}
{#if label}
    <LabelList {...typeof label === 'object' ? label : {}} content={typeof label === 'function' ? label : undefined} />
{/if}
{@render children?.()}
