<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { AnimationActive, AnimationEasing, AxisId, BarRectangleItem, BarShapeProps, DataKey, GraphicalItemSettings, ItemLabel, LabelListEntry, SvgAttributes } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy, untrack } from 'svelte';

    import { ChartAnimation } from '@/frontend/lib/core/chart/animation.svelte';
    import { computeBarRectangles } from '@/frontend/lib/core/chart/cartesian';
    import { getChartContext, setCellRegistry, setLabelListContext } from '@/frontend/lib/core/chart/context';
    import { getTooltipNameProp, interpolate, live, toSvgAttributes } from '@/frontend/lib/core/chart/util';

    import LabelList from './LabelList.svelte';
    import Rectangle from './Rectangle.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props extends SvgAttributes {
        dataKey: DataKey;
        name?: string;
        xAxisId?: AxisId;
        yAxisId?: AxisId;
        stackId?: string | number;
        barSize?: number | string;
        maxBarSize?: number;
        minPointSize?: number;
        hide?: boolean;
        legendType?: string;
        tooltipType?: string;
        unit?: string;
        fill?: string;
        stroke?: string;
        strokeWidth?: number | string;
        radius?: number | number[];
        /** highlight of the bar under the tooltip: true reuses `shape`, an object adds attributes */
        activeBar?: boolean | SvgAttributes | Snippet<[BarShapeProps]>;
        /** full-height track behind every bar */
        background?: boolean | SvgAttributes | Snippet<[BarShapeProps]>;
        shape?: Snippet<[BarShapeProps]>;
        label?: ItemLabel;
        isAnimationActive?: AnimationActive;
        animationBegin?: number;
        animationDuration?: number;
        animationEasing?: AnimationEasing;
        zIndex?: number;
        class?: string;
        /** Cell and LabelList children */
        children?: Snippet;
    }

    /**
     * define props
     *
     * Defaults are recharts' defaultBarProps.
     */
    let {
        dataKey,
        name,
        xAxisId = 0,
        yAxisId = 0,
        stackId,
        barSize,
        maxBarSize,
        minPointSize = 0,
        hide = false,
        legendType = 'rect',
        tooltipType,
        unit,
        fill,
        stroke,
        strokeWidth,
        radius,
        activeBar = false,
        background = false,
        shape,
        label = false,
        isAnimationActive = 'auto',
        animationBegin = 0,
        animationDuration = 400,
        animationEasing = 'ease',
        zIndex = 300,
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const chart = getChartContext();
    const uid = $props.id();
    const id = `recharts-bar-${uid}`;

    let cells = $state.raw<{ readonly props: Record<string, unknown> }[]>([]);
    setCellRegistry({
        register(cell) {
            untrack(() => (cells = [...cells, cell]));
            return () => untrack(() => (cells = cells.filter((entry) => entry !== cell)));
        },
    });

    const settings: GraphicalItemSettings = $derived({
        id,
        type: 'bar',
        dataKey,
        data: undefined,
        hide,
        xAxisId,
        yAxisId,
        stackId: stackId == null ? undefined : String(stackId),
        barSize,
        maxBarSize,
        minPointSize,
        baseValue: undefined,
        connectNulls: false,
        hasCustomShape: !!shape,
        legendPayload: [{ inactive: hide, dataKey, type: legendType, color: fill, value: getTooltipNameProp(name, dataKey), payload: { dataKey, name, fill, stroke, legendType, hide } }],
        tooltip: {
            dataDefinedOnItem: undefined,
            getPosition: () => undefined,
            settings: { stroke, strokeWidth, fill, dataKey, nameKey: undefined, name: getTooltipNameProp(name, dataKey), hide, type: tooltipType, color: fill, unit, graphicalItemId: id },
        },
    });
    onDestroy(chart.addItem(live(() => settings)));

    /**
     * define variable
     */
    const animation = new ChartAnimation<BarRectangleItem[] | undefined>(() => ({ isAnimationActive, animationBegin, animationDuration, animationEasing }));

    /** every bar after layout, with Cell overrides */
    const rects = $derived.by(() => {
        const model = chart.model;
        if (!model || hide) return undefined;
        return computeBarRectangles(
            chart.input,
            model,
            settings,
            cells.map((cell) => cell.props),
        );
    });

    /** the bars to draw this frame (recharts' RectanglesWithAnimation) */
    const step = $derived.by(() => {
        const { from, t } = animation.frame(rects);
        if (!rects || t === 1) return { rects, t };
        const horizontal = chart.layout === 'horizontal';
        const result = rects.map((entry, index) => {
            const prev = from?.[index];
            if (prev) {
                return {
                    ...entry,
                    x: interpolate(prev.x, entry.x, t),
                    y: interpolate(prev.y, entry.y, t),
                    width: interpolate(prev.width, entry.width, t),
                    height: interpolate(prev.height, entry.height, t),
                };
            }
            if (horizontal) return { ...entry, y: interpolate(entry.stackedBarStart, entry.y, t), height: interpolate(0, entry.height, t) };
            return { ...entry, x: interpolate(entry.stackedBarStart, entry.x, t), width: interpolate(0, entry.width, t) };
        });
        return { rects: result, t };
    });

    /** svg attributes every bar gets (recharts' baseProps: the Bar's own svg props, `name` stringified) */
    const baseAttributes = $derived({ fill, stroke, 'stroke-width': strokeWidth, ...toSvgAttributes(rest), name: String(name) });
    const activeIndex = $derived(chart.activeIndex);
    const activeDataKey = $derived(chart.activeDataKey);

    /** label boxes, handed to LabelList children while the bars are at rest */
    const labelEntries: LabelListEntry[] | undefined = $derived(
        step.t === 1
            ? rects?.map((entry) => {
                  const viewBox = { x: entry.x, y: entry.y, width: entry.width, height: entry.height };
                  return { ...viewBox, value: entry.value, payload: entry.payload, parentViewBox: entry.parentViewBox, viewBox, fill: entry.fill as string | undefined };
              })
            : undefined,
    );
    setLabelListContext(() => labelEntries);

    /**
     * whether `entry` is the bar under the tooltip
     */
    function isActive(entry: BarRectangleItem): boolean {
        return !!activeBar && String(entry.originalDataIndex) === activeIndex && (activeDataKey == null || dataKey === activeDataKey);
    }

    /**
     * props a shape snippet gets
     */
    function shapeProps(entry: BarRectangleItem, index: number, active: boolean): BarShapeProps {
        return { ...baseAttributes, radius, ...entry, index, dataKey, isActive: active };
    }

    /**
     * svg attributes a Cell adds to one bar
     */
    function cellAttributes(index: number): Record<string, unknown> {
        return toSvgAttributes(cells[index]?.props);
    }

    /**
     * presentation attributes a data entry carries (`fill` per row): recharts spreads the entry over the
     * Bar's props, and its svg filter keeps only real attributes
     */
    function entryAttributes(entry: BarRectangleItem): Record<string, unknown> {
        const keys = ['fill', 'stroke', 'strokeWidth', 'fillOpacity', 'strokeOpacity', 'opacity'];
        if (typeof entry.payload !== 'object' || entry.payload === null) return {};
        return toSvgAttributes(Object.fromEntries(keys.filter((key) => key in entry.payload).map((key) => [key, entry.payload[key]])));
    }

    /**
     * define effect
     *
     * Start a new run whenever the bar geometry changes; the clock only writes its state from animation frames.
     */
    $effect(() => animation.track(rects));
    onDestroy(() => animation.destroy());
</script>

{#snippet rectangle(entry: BarRectangleItem, index: number, option: Props['activeBar'], active: boolean)}
    <g class="recharts-layer {active ? 'recharts-active-bar' : 'recharts-inactive-bar'}">
        {#if typeof option === 'function'}
            {@render option(shapeProps(entry, index, active))}
        {:else if shape && (option === true || option === undefined)}
            {@render shape(shapeProps(entry, index, active))}
        {:else}
            <Rectangle
                {...baseAttributes}
                {...entryAttributes(entry)}
                {radius}
                x={entry.x}
                y={entry.y}
                width={entry.width}
                height={entry.height}
                {...cellAttributes(entry.originalDataIndex)}
                {...typeof option === 'object' ? toSvgAttributes(option) : {}}
            />
        {/if}
    </g>
{/snippet}

{#if !hide && step.rects}
    <ZIndexLayer {zIndex}>
        <g class={['recharts-layer recharts-bar', className]} {id}>
            <g class="recharts-layer recharts-bar-rectangles">
                {#if background}
                    <ZIndexLayer zIndex={typeof background === 'object' && typeof background.zIndex === 'number' ? background.zIndex : -50}>
                        {#each step.rects as entry, index (index)}
                            {@const box = { ...entry, ...entry.background }}
                            {@const active = String(index) === activeIndex}
                            <g class="recharts-layer {active ? 'recharts-active-bar' : 'recharts-inactive-bar'}">
                                {#if typeof background === 'function'}
                                    {@render background({ ...shapeProps(box, index, active), class: 'recharts-bar-background-rectangle' })}
                                {:else}
                                    <Rectangle
                                        {...baseAttributes}
                                        {radius}
                                        fill="#eee"
                                        x={box.x}
                                        y={box.y}
                                        width={box.width}
                                        height={box.height}
                                        {...typeof background === 'object' ? toSvgAttributes(background) : {}}
                                        class="recharts-bar-background-rectangle"
                                    />
                                {/if}
                            </g>
                        {/each}
                    </ZIndexLayer>
                {/if}
                <g class="recharts-layer">
                    {#each step.rects as entry, index (index)}
                        <g class="recharts-layer recharts-bar-rectangle">
                            {#if isActive(entry)}
                                <ZIndexLayer zIndex={1000}>
                                    <g class="recharts-layer recharts-bar-stack-layer">
                                        {@render rectangle(entry, index, activeBar, true)}
                                    </g>
                                </ZIndexLayer>
                            {:else}
                                {@render rectangle(entry, index, undefined, false)}
                            {/if}
                        </g>
                    {/each}
                </g>
            </g>
        </g>
    </ZIndexLayer>
{/if}
{#if label}
    <LabelList {...typeof label === 'object' ? label : {}} content={typeof label === 'function' ? label : undefined} />
{/if}
{@render children?.()}
