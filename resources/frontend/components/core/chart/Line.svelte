<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { AnimationActive, AnimationEasing, AxisId, CurvePoint, CurveType, DataKey, DotProps, GraphicalItemSettings, ItemDot, ItemLabel, LabelListEntry, SvgAttributes } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy } from 'svelte';

    import { ChartAnimation } from '@/frontend/lib/core/chart/animation.svelte';
    import { computeLinePoints } from '@/frontend/lib/core/chart/cartesian';
    import { getChartContext, setLabelListContext } from '@/frontend/lib/core/chart/context';
    import { getTooltipNameProp, interpolate, live, toSvgAttributes } from '@/frontend/lib/core/chart/util';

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
        hide?: boolean;
        legendType?: string;
        tooltipType?: string;
        unit?: string;
        stroke?: string;
        strokeWidth?: number | string;
        strokeDasharray?: string | number;
        fill?: string;
        connectNulls?: boolean;
        dot?: ItemDot;
        activeDot?: ItemDot;
        label?: ItemLabel;
        isAnimationActive?: AnimationActive;
        animateNewValues?: boolean;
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
     * Defaults are recharts' defaultLineProps.
     */
    let {
        dataKey,
        name,
        data,
        type = 'linear',
        xAxisId = 0,
        yAxisId = 0,
        hide = false,
        legendType = 'line',
        tooltipType,
        unit,
        stroke = '#3182bd',
        strokeWidth = 1,
        strokeDasharray,
        fill = '#fff',
        connectNulls = false,
        dot = true,
        activeDot = true,
        label = false,
        isAnimationActive = 'auto',
        animateNewValues = true,
        animationBegin = 0,
        animationDuration = 1500,
        animationEasing = 'ease',
        zIndex = 400,
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const chart = getChartContext();
    const uid = $props.id();
    const id = `recharts-line-${uid}`;

    const settings: GraphicalItemSettings = $derived({
        id,
        type: 'line',
        dataKey,
        data,
        hide,
        xAxisId,
        yAxisId,
        stackId: undefined,
        barSize: undefined,
        maxBarSize: undefined,
        minPointSize: 0,
        baseValue: undefined,
        connectNulls,
        hasCustomShape: false,
        legendPayload: [{ inactive: hide, dataKey, type: legendType, color: stroke, value: getTooltipNameProp(name, dataKey), payload: { dataKey, name, stroke, strokeDasharray, legendType, hide } }],
        tooltip: {
            dataDefinedOnItem: data,
            getPosition: () => undefined,
            settings: { stroke, strokeWidth, fill, dataKey, nameKey: undefined, name: getTooltipNameProp(name, dataKey), hide, type: tooltipType, color: stroke, unit, graphicalItemId: id },
        },
    });
    onDestroy(chart.addItem(live(() => settings)));

    /**
     * define variable
     */
    const animation = new ChartAnimation<CurvePoint[] | undefined>(() => ({ isAnimationActive, animationBegin, animationDuration, animationEasing }));
    let curve: SVGPathElement | null = null;

    const points = $derived.by(() => {
        const model = chart.model;
        if (!model || hide) return undefined;
        return computeLinePoints(chart.input, model, settings);
    });

    /** points and dash pattern to draw this frame (recharts' CurveWithAnimation) */
    const step = $derived.by(() => {
        const { from, t } = animation.frame(points);
        if (!points) return { points, t, dasharray: undefined };
        let total = 0;
        try {
            total = curve?.getTotalLength() ?? 0;
        } catch {
            total = 0;
        }
        const current = from ? total : Math.min(interpolate(0, total, t), total);
        let dasharray = strokeDasharray == null ? undefined : String(strokeDasharray);
        /*
         * At rest the line is drawn in full: recharts writes `${length}px ${length}px` there, which looks
         * the same, but a length read before the path updated would cut the line short.
         */
        if (isAnimationActive && t < 1) dasharray = strokeDasharray ? dashed(current, total, String(strokeDasharray)) : `${current}px ${total}px`;
        if (!from || t === 1) return { points, t, dasharray };
        const factor = from.length / points.length;
        const { width, height } = chart;
        const stepPoints = points.map((entry, index) => {
            const prev = from[Math.floor(index * factor)];
            if (prev) return { ...entry, x: interpolate(prev.x, entry.x ?? 0, t), y: interpolate(prev.y, entry.y ?? 0, t) };
            if (animateNewValues) return { ...entry, x: interpolate(width * 2, entry.x ?? 0, t), y: interpolate(height / 2, entry.y ?? 0, t) };
            return entry;
        });
        return { points: stepPoints, t, dasharray };
    });

    /** svg attributes of the line (recharts' svgPropertiesNoEvents of the Line props) */
    const lineAttributes = $derived({ stroke, 'stroke-width': strokeWidth, fill, ...toSvgAttributes(rest), width: chart.offset.width, height: chart.offset.height });
    const dotAttributes = $derived(typeof dot === 'object' ? toSvgAttributes(dot) : {});
    const showDots = $derived(!!step.points && (!!dot || step.points.length === 1));

    const labelEntries: LabelListEntry[] | undefined = $derived(
        step.t === 1
            ? points?.map((point) => {
                  const viewBox = { x: point.x ?? 0, y: point.y ?? 0, width: 0, height: 0 };
                  return { ...viewBox, value: point.value, payload: point.payload, viewBox, parentViewBox: undefined, fill: undefined };
              })
            : undefined,
    );
    setLabelListContext(() => labelEntries);

    /**
     * dash pattern that reveals `length` of a dashed line (recharts' getStrokeDasharray)
     */
    function dashed(length: number, total: number, pattern: string): string {
        const lines = pattern.split(/[,\s]+/gim).map((num) => parseFloat(num));
        const lineLength = lines.reduce((sum, next) => sum + next, 0);
        if (!lineLength) return `${length}px ${total}px`;
        const count = Math.floor(length / lineLength);
        const remain = length % lineLength;
        let remainLines: number[] = [];
        for (let i = 0, sum = 0; i < lines.length; sum += lines[i] ?? 0, ++i) {
            if (sum + lines[i] > remain) {
                remainLines = [...lines.slice(0, i), remain - sum];
                break;
            }
        }
        const emptyLines = remainLines.length % 2 === 0 ? [0, total] : [total];
        const repeated = Array.from({ length: count }, () => lines).flat();
        return [...repeated, ...remainLines, ...emptyLines].map((line) => `${line}px`).join(', ');
    }

    /**
     * props a custom dot snippet gets
     */
    function dotProps(point: CurvePoint, index: number): DotProps {
        return { r: 3, ...lineAttributes, ...dotAttributes, index, cx: point.x ?? 0, cy: point.y ?? 0, dataKey, value: point.value, payload: point.payload };
    }

    /**
     * keep the drawn path, to measure its length for the draw-in animation
     */
    function track(element: SVGPathElement) {
        curve = element;
        return () => {
            if (curve === element) curve = null;
        };
    }

    /**
     * define effect
     *
     * Start a new run whenever the points change; the clock only writes its state from animation frames.
     */
    $effect(() => animation.track(points));
    onDestroy(() => animation.destroy());
</script>

{#if !hide && step.points}
    <ZIndexLayer {zIndex}>
        <g class={['recharts-layer recharts-line', className]}>
            {#if step.points.length > 1}
                <Curve {...lineAttributes} fill="none" class="recharts-line-curve" points={step.points} {type} layout={chart.layout} {connectNulls} stroke-dasharray={step.dasharray} {@attach track} />
            {/if}
            {#if showDots}
                <ZIndexLayer zIndex={600}>
                    <g class="recharts-layer recharts-line-dots">
                        {#each step.points as point, index (index)}
                            {#if typeof dot === 'function'}
                                {@render dot(dotProps(point, index))}
                            {:else}
                                <Dot r={3} {...lineAttributes} {...dotAttributes} cx={point.x} cy={point.y} class="recharts-line-dot" />
                            {/if}
                        {/each}
                    </g>
                </ZIndexLayer>
            {/if}
        </g>
    </ZIndexLayer>
    <ActivePoints {points} mainColor={stroke} {activeDot} {dataKey} />
{/if}
{#if label}
    <LabelList {...typeof label === 'object' ? label : {}} content={typeof label === 'function' ? label : undefined} />
{/if}
{@render children?.()}
