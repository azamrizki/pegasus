<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { AnimationActive, AnimationEasing, AxisId, CurvePoint, CurveType, DataKey, DotProps, GraphicalItemSettings, ItemDot, ItemLabel, LabelListEntry, SvgAttributes } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy } from 'svelte';

    import { ChartAnimation } from '@/frontend/lib/core/chart/animation.svelte';
    import { computeArea } from '@/frontend/lib/core/chart/cartesian';
    import { getChartContext, setLabelListContext } from '@/frontend/lib/core/chart/context';
    import { getTooltipNameProp, interpolate, isNumber, isWellBehavedNumber, live, toSvgAttributes } from '@/frontend/lib/core/chart/util';

    import ActivePoints from './ActivePoints.svelte';
    import Curve from './Curve.svelte';
    import Dot from './Dot.svelte';
    import LabelList from './LabelList.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props extends SvgAttributes {
        dataKey: DataKey;
        name?: string;
        data?: unknown[];
        type?: CurveType;
        xAxisId?: AxisId;
        yAxisId?: AxisId;
        stackId?: string | number;
        baseValue?: number | 'dataMin' | 'dataMax';
        hide?: boolean;
        legendType?: string;
        tooltipType?: string;
        unit?: string;
        stroke?: string;
        strokeWidth?: number | string;
        fill?: string;
        fillOpacity?: number | string;
        connectNulls?: boolean;
        dot?: ItemDot;
        activeDot?: ItemDot;
        label?: ItemLabel;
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
     * Defaults are recharts' defaultAreaProps.
     */
    let {
        dataKey,
        name,
        data,
        type = 'linear',
        xAxisId = 0,
        yAxisId = 0,
        stackId,
        baseValue,
        hide = false,
        legendType = 'line',
        tooltipType,
        unit,
        stroke = '#3182bd',
        strokeWidth = 1,
        fill = '#3182bd',
        fillOpacity = 0.6,
        connectNulls = false,
        dot = false,
        activeDot = true,
        label = false,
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
    const uid = $props.id();
    const id = `recharts-area-${uid}`;
    const color = $derived(stroke && stroke !== 'none' ? stroke : fill);

    const settings: GraphicalItemSettings = $derived({
        id,
        type: 'area',
        dataKey,
        data,
        hide,
        xAxisId,
        yAxisId,
        stackId: stackId == null ? undefined : String(stackId),
        barSize: undefined,
        maxBarSize: undefined,
        minPointSize: 0,
        baseValue,
        connectNulls,
        hasCustomShape: false,
        legendPayload: [{ inactive: hide, dataKey, type: legendType, color, value: getTooltipNameProp(name, dataKey), payload: { dataKey, name, stroke, fill, legendType, hide } }],
        tooltip: {
            dataDefinedOnItem: data,
            getPosition: () => undefined,
            settings: { stroke, strokeWidth, fill, dataKey, nameKey: undefined, name: getTooltipNameProp(name, dataKey), hide, type: tooltipType, color, unit, graphicalItemId: id },
        },
    });
    onDestroy(chart.addItem(live(() => settings)));

    /**
     * define variable
     */
    type AreaPath = { points: CurvePoint[]; baseLine: number | CurvePoint[] };
    type Shape = AreaPath & { width: number; height: number };
    const animation = new ChartAnimation<Shape | undefined>(() => ({ isAnimationActive, animationBegin, animationDuration, animationEasing }), redraws);

    const area = $derived.by(() => {
        const model = chart.model;
        if (!model || hide) return undefined;
        return computeArea({ ...chart.input, baseValue: chart.root.baseValue }, model, settings);
    });
    const shape: Shape | undefined = $derived(area ? { points: area.points, baseLine: area.baseLine, width: chart.width, height: chart.height } : undefined);

    /**
     * shape to draw this frame (recharts' AreaWithAnimation): morph from the previous shape, else reveal
     * left to right. Like recharts, the reveal clip goes once the area re-renders with its previous points
     * set: at the end of the animation, or (no animation) when a later geometry replaces the first one.
     */
    const step: { shape: AreaPath | undefined; t: number; morph: boolean } = $derived.by(() => {
        const { from, t, redrawn } = animation.frame(shape);
        if (!shape) return { shape: undefined, t, morph: false };
        if (!from || t === 1) return { shape: shape, t, morph: !!from || (t === 1 && (animation.enabled || redrawn)) };
        const factor = from.points.length / shape.points.length;
        const points = shape.points.map((entry, index) => {
            const prev = from.points[Math.floor(index * factor)];
            return prev ? { ...entry, x: interpolate(prev.x, entry.x ?? 0, t), y: interpolate(prev.y, entry.y ?? 0, t) } : entry;
        });
        let baseLine: number | CurvePoint[];
        if (isNumber(shape.baseLine)) baseLine = interpolate(isNumber(from.baseLine) ? from.baseLine : undefined, shape.baseLine, t);
        else {
            const prevBase = from.baseLine;
            baseLine = shape.baseLine.map((entry, index) => {
                const prev = Array.isArray(prevBase) ? prevBase[Math.floor(index * factor)] : undefined;
                return prev ? { ...entry, x: interpolate(prev.x, entry.x ?? 0, t), y: interpolate(prev.y, entry.y ?? 0, t) } : entry;
            });
        }
        return { shape: { points, baseLine }, t, morph: true };
    });

    /** the reveal clip rectangle (recharts' ClipRect) */
    const clipRect = $derived.by(() => {
        const current = step.shape;
        if (!current) return undefined;
        const { points, baseLine } = current;
        const alpha = step.t;
        const extra = strokeWidth ? parseInt(String(strokeWidth), 10) : 1;
        if (chart.layout === 'vertical') {
            const startY = points[0]?.y;
            const endY = points[points.length - 1]?.y;
            if (!isWellBehavedNumber(startY) || !isWellBehavedNumber(endY)) return undefined;
            const height = alpha * Math.abs(startY - endY);
            let maxX = Math.max(...points.map((entry) => entry.x || 0));
            if (isNumber(baseLine)) maxX = Math.max(baseLine, maxX);
            else if (baseLine.length) maxX = Math.max(...baseLine.map((entry) => entry.x || 0), maxX);
            return { x: 0, y: startY < endY ? startY : startY - height, width: maxX + extra, height: Math.floor(height) };
        }
        const startX = points[0]?.x;
        const endX = points[points.length - 1]?.x;
        if (!isWellBehavedNumber(startX) || !isWellBehavedNumber(endX)) return undefined;
        const width = alpha * Math.abs(startX - endX);
        let maxY = Math.max(...points.map((entry) => entry.y || 0));
        if (isNumber(baseLine)) maxY = Math.max(baseLine, maxY);
        else if (baseLine.length) maxY = Math.max(...baseLine.map((entry) => entry.y || 0), maxY);
        return { x: startX < endX ? startX : startX - width, y: 0, width, height: Math.floor(maxY + extra) };
    });

    /** svg attributes of the area (recharts' svgPropertiesNoEvents of the Area props) */
    const areaAttributes = $derived({
        stroke,
        'stroke-width': strokeWidth,
        fill,
        'fill-opacity': fillOpacity,
        ...toSvgAttributes(rest),
        width: chart.offset.width,
        height: chart.offset.height,
    });
    const dotAttributes = $derived(typeof dot === 'object' ? toSvgAttributes(dot) : {});
    const clipId = $derived(`animationClipPath-${id}`);

    const labelEntries: LabelListEntry[] | undefined = $derived(
        step.t === 1
            ? area?.points.map((point) => {
                  const viewBox = { x: point.x ?? 0, y: point.y ?? 0, width: 0, height: 0 };
                  return { ...viewBox, value: point.value, payload: point.payload, viewBox, parentViewBox: undefined, fill: undefined };
              })
            : undefined,
    );
    setLabelListContext(() => labelEntries);

    /**
     * whether `next` re-renders the area in recharts' sense: other points at the same chart size. recharts'
     * first area render already has the measured size (its items register after the first commit), so the
     * initial-dimension layout does not count; a legend measured later, or new data, does.
     */
    function redraws(previous: Shape | undefined, next: Shape | undefined): boolean {
        if (!previous || !next || previous.width !== next.width || previous.height !== next.height) return false;
        const samePoints = (left: CurvePoint[], right: CurvePoint[]) => left.length === right.length && left.every((point, index) => point.x === right[index].x && point.y === right[index].y);
        if (!samePoints(previous.points, next.points)) return true;
        if (Array.isArray(previous.baseLine) && Array.isArray(next.baseLine)) return !samePoints(previous.baseLine, next.baseLine);
        return previous.baseLine !== next.baseLine;
    }

    /**
     * props a custom dot snippet gets
     */
    function dotProps(point: CurvePoint, index: number): DotProps {
        return { r: 3, ...areaAttributes, ...dotAttributes, index, cx: point.x ?? 0, cy: point.y ?? 0, dataKey, value: point.value, payload: point.payload };
    }

    /**
     * define effect
     *
     * Start a new run whenever the shape changes; the clock only writes its state from animation frames.
     */
    $effect(() => animation.track(shape));
    onDestroy(() => animation.destroy());
</script>

{#snippet staticArea(current: AreaPath)}
    {#if current.points.length > 1}
        <g class="recharts-layer">
            <Curve
                {...areaAttributes}
                {id}
                points={current.points}
                {connectNulls}
                {type}
                baseLine={current.baseLine}
                layout={chart.layout}
                stroke="none"
                class="recharts-area-area"
            />
            {#if stroke !== 'none'}
                <Curve {...areaAttributes} class="recharts-area-curve" layout={chart.layout} {type} {connectNulls} fill="none" points={current.points} />
                {#if area?.isRange && Array.isArray(current.baseLine)}
                    <Curve {...areaAttributes} class="recharts-area-curve" layout={chart.layout} {type} {connectNulls} fill="none" points={current.baseLine} />
                {/if}
            {/if}
        </g>
    {/if}
    {#if dot || current.points.length === 1}
        <ZIndexLayer zIndex={600}>
            <g class="recharts-layer recharts-area-dots">
                {#each current.points as point, index (index)}
                    {#if typeof dot === 'function'}
                        {@render dot(dotProps(point, index))}
                    {:else}
                        <Dot r={3} {...areaAttributes} {...dotAttributes} cx={point.x} cy={point.y} class="recharts-area-dot" />
                    {/if}
                {/each}
            </g>
        </ZIndexLayer>
    {/if}
{/snippet}

{#if !hide && step.shape}
    <ZIndexLayer {zIndex}>
        <g class={['recharts-layer recharts-area', className]}>
            {#if step.morph}
                {@render staticArea(step.shape)}
            {:else}
                <g class="recharts-layer">
                    {#if isAnimationActive}
                        <defs>
                            <clipPath id={clipId}>
                                {#if clipRect}
                                    <rect {...clipRect} />
                                {/if}
                            </clipPath>
                        </defs>
                    {/if}
                    <g class="recharts-layer" clip-path="url(#{clipId})">
                        {@render staticArea(step.shape)}
                    </g>
                </g>
            {/if}
        </g>
    </ZIndexLayer>
    <ActivePoints points={area?.points} mainColor={color} {activeDot} {dataKey} />
    {#if area?.isRange && Array.isArray(area.baseLine)}
        <ActivePoints points={area.baseLine} mainColor={color} {activeDot} {dataKey} />
    {/if}
{/if}
{#if label}
    <LabelList {...typeof label === 'object' ? label : {}} content={typeof label === 'function' ? label : undefined} />
{/if}
{@render children?.()}
