<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { PieLabelLineProps, PieLabelProps, PieSectorItem, PieSectorShapeProps, PieSettings } from '@/frontend/lib/core/chart/polar';
    import type { AnimationActive, AnimationEasing, DataKey, GraphicalItemSettings, LabelListEntry, LegendPayloadEntry, SvgAttributes, TextAnchor } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy, untrack } from 'svelte';
    import { on } from 'svelte/events';

    import { ChartAnimation } from '@/frontend/lib/core/chart/animation.svelte';
    import { getChartContext, setCellRegistry, setLabelListContext } from '@/frontend/lib/core/chart/context';
    import { computePieSectors, pickSvgProps, svgAttributesOf } from '@/frontend/lib/core/chart/polar';
    import { getPolarContext } from '@/frontend/lib/core/chart/polarState.svelte';
    import { getTooltipNameProp, getValueByDataKey, interpolate, live, polarToCartesian } from '@/frontend/lib/core/chart/util';

    import Curve from './Curve.svelte';
    import LabelList from './LabelList.svelte';
    import Sector from './Sector.svelte';
    import Text from './Text.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    type ShapeOption = boolean | SvgAttributes | Snippet<[PieSectorShapeProps]>;

    interface Props extends SvgAttributes {
        data?: unknown[];
        dataKey?: DataKey;
        nameKey?: DataKey;
        name?: string;
        cx?: number | string;
        cy?: number | string;
        startAngle?: number;
        endAngle?: number;
        innerRadius?: number | string;
        outerRadius?: number | string | ((entry: any) => number | string);
        paddingAngle?: number;
        minAngle?: number;
        cornerRadius?: number | string;
        maxRadius?: number;
        fill?: string;
        stroke?: string;
        strokeWidth?: number | string;
        hide?: boolean;
        legendType?: string;
        tooltipType?: string;
        /** draws every sector; replaces activeShape / inactiveShape */
        shape?: Snippet<[PieSectorShapeProps]>;
        /** the sector under the tooltip */
        activeShape?: ShapeOption;
        /** the other sectors while one is active */
        inactiveShape?: ShapeOption;
        /** labels outside the sectors: true, svg props (offsetRadius, or position for a LabelList), or a snippet */
        label?: boolean | (SvgAttributes & { offsetRadius?: number }) | Snippet<[PieLabelProps]>;
        labelLine?: boolean | SvgAttributes | Snippet<[PieLabelLineProps]>;
        rootTabIndex?: number;
        isAnimationActive?: AnimationActive;
        animationBegin?: number;
        animationDuration?: number;
        animationEasing?: AnimationEasing;
        zIndex?: number;
        class?: string;
        /** Cell, Label and LabelList children */
        children?: Snippet;
    }

    /**
     * define props
     *
     * Defaults are recharts' defaultPieProps.
     */
    let {
        data,
        dataKey = 'value',
        nameKey = 'name',
        name,
        cx = '50%',
        cy = '50%',
        startAngle = 0,
        endAngle = 360,
        innerRadius = 0,
        outerRadius = '80%',
        paddingAngle = 0,
        minAngle = 0,
        cornerRadius,
        maxRadius,
        fill = '#808080',
        stroke = '#fff',
        strokeWidth,
        hide = false,
        legendType = 'rect',
        tooltipType,
        shape,
        activeShape,
        inactiveShape,
        label = false,
        labelLine = true,
        rootTabIndex = 0,
        isAnimationActive = 'auto',
        animationBegin = 400,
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
    const id = `recharts-pie-${uid}`;

    let cells = $state.raw<{ readonly props: Record<string, unknown> }[]>([]);
    setCellRegistry({
        register(cell) {
            untrack(() => (cells = [...cells, cell]));
            return () => untrack(() => (cells = cells.filter((entry) => entry !== cell)));
        },
    });

    /**
     * define variable
     */
    /** the Pie's own svg props, spread into every sector and label (recharts' presentationProps) */
    const presentationProps = $derived(pickSvgProps({ ...rest, fill, stroke, strokeWidth, name }));
    const cellProps = $derived(cells.map((cell) => cell.props));

    /** rows the pie draws: its own data, the chart's, or one per Cell */
    const displayedData = $derived.by(() => {
        let rows: unknown[] | undefined = data?.length ? data : chart.data;
        if (!rows.length && cellProps.length) rows = cellProps.map((props) => ({ ...presentationProps, ...props }));
        return rows;
    });

    const pieSettings: PieSettings = $derived({
        id,
        dataKey,
        nameKey,
        tooltipType,
        fill,
        cx,
        cy,
        startAngle,
        endAngle,
        paddingAngle,
        minAngle,
        innerRadius,
        outerRadius,
        cornerRadius,
        maxRadius,
        presentationProps,
    });

    /** every sector after layout */
    const sectors = $derived(chart.width > 0 && chart.height > 0 ? computePieSectors(pieSettings, displayedData, cellProps, polar.offset) : undefined);

    /** fill an activeShape object or element forces on the tooltip rows */
    const activeShapeFill = $derived(typeof activeShape === 'object' && typeof activeShape.fill === 'string' ? activeShape.fill : undefined);

    const legendPayload: LegendPayloadEntry[] = $derived(
        displayedData.map((entry, i) => {
            const entryFill = entry != null && typeof entry === 'object' && 'fill' in entry ? (entry.fill as string) : undefined;
            return {
                value: getTooltipNameProp(getValueByDataKey(entry, nameKey, name), dataKey),
                color: (cellProps[i]?.fill as string | undefined) ?? entryFill ?? fill,
                payload: entry,
                type: legendType,
            };
        }),
    );

    const settings: GraphicalItemSettings = $derived({
        id,
        type: 'pie',
        dataKey,
        data,
        hide,
        xAxisId: 0,
        yAxisId: 0,
        angleAxisId: 0,
        radiusAxisId: 0,
        stackId: undefined,
        barSize: undefined,
        maxBarSize: undefined,
        minPointSize: 0,
        baseValue: undefined,
        connectNulls: false,
        hasCustomShape: !!shape,
        legendPayload,
        tooltip: {
            dataDefinedOnItem:
                sectors?.map((sector) => (activeShapeFill == null ? sector.tooltipPayload : sector.tooltipPayload.map((item) => ({ ...item, color: activeShapeFill, fill: activeShapeFill })))) ?? [],
            getPosition: (index) => sectors?.[Number(index)]?.tooltipPosition,
            settings: { stroke, strokeWidth, fill, dataKey, nameKey, name: getTooltipNameProp(name, dataKey), hide, type: tooltipType, color: fill, unit: '', graphicalItemId: id },
        },
    });
    onDestroy(chart.addItem(live(() => settings)));

    const animation = new ChartAnimation<PieSectorItem[] | undefined>(() => ({ isAnimationActive, animationBegin, animationDuration, animationEasing }));

    /** the sectors to draw this frame: each one sweeps open from where the previous ends */
    const step = $derived.by(() => {
        const { from, t } = animation.frame(sectors);
        if (!sectors || t === 1) return { sectors, t };
        let current = sectors[0]?.startAngle ?? 0;
        const result = sectors.map((entry, index) => {
            const prev = from?.[index];
            const padding = index > 0 ? entry.paddingAngle : 0;
            const angle = interpolate(prev ? prev.endAngle - prev.startAngle : 0, entry.endAngle - entry.startAngle, t);
            const latest = { ...entry, startAngle: current + padding, endAngle: current + angle + padding };
            current = latest.endAngle;
            return latest;
        });
        return { sectors: result, t };
    });
    const showLabels = $derived(step.t === 1);

    const activeIndex = $derived(chart.activeIndex);
    const activeDataKey = $derived(chart.activeDataKey);
    const activeItemId = $derived(chart.interaction.graphicalItemId);

    /** label boxes for LabelList children, while the sectors are at rest */
    const labelEntries: LabelListEntry[] | undefined = $derived(
        showLabels && sectors
            ? sectors.map((entry) => ({
                  value: entry.value,
                  payload: entry.payload,
                  parentViewBox: undefined,
                  viewBox: { cx: entry.cx, cy: entry.cy, innerRadius: entry.innerRadius, outerRadius: entry.outerRadius, startAngle: entry.startAngle, endAngle: entry.endAngle, clockWise: false },
                  fill: entry.fill,
              }))
            : undefined,
    );
    setLabelListContext(() => labelEntries);

    /** the outside labels (recharts' PieLabels) */
    const labels = $derived.by(() => {
        if (!showLabels || !label || !sectors || (typeof label === 'object' && 'position' in label)) return undefined;
        const custom = typeof label === 'object' ? pickSvgProps(label) : {};
        const customLine = typeof labelLine === 'object' ? pickSvgProps(labelLine) : {};
        const offsetRadius = (typeof label === 'object' && typeof label.offsetRadius === 'number' && label.offsetRadius) || 20;
        return sectors.map((entry, index) => {
            const midAngle = (entry.startAngle + entry.endAngle) / 2;
            const end = polarToCartesian(entry.cx, entry.cy, entry.outerRadius + offsetRadius, midAngle);
            const textAnchor: TextAnchor = end.x > entry.cx ? 'start' : end.x < entry.cx ? 'end' : 'middle';
            const text: PieLabelProps = { ...presentationProps, ...entry, stroke: 'none', ...custom, index, textAnchor, ...end };
            const line: PieLabelLineProps = {
                ...presentationProps,
                ...entry,
                fill: 'none',
                stroke: entry.fill,
                ...customLine,
                index,
                points: [polarToCartesian(entry.cx, entry.cy, entry.outerRadius, midAngle), end],
            };
            return { key: `label-${entry.startAngle}-${entry.endAngle}-${entry.midAngle}-${index}`, text, line, value: getValueByDataKey(entry, dataKey) };
        });
    });

    /**
     * whether sector `index` is the one under the tooltip (only in the hovered pie when several share a dataKey)
     */
    function isActive(index: number): boolean {
        return String(index) === activeIndex && (activeDataKey == null || dataKey === activeDataKey) && (activeItemId == null || activeItemId === id);
    }

    /**
     * props a sector shape gets
     */
    function shapeProps(entry: PieSectorItem, index: number, active: boolean): PieSectorShapeProps {
        return { ...entry, stroke: entry.stroke, tabindex: -1, 'data-recharts-item-index': index, 'data-recharts-item-graphical-item-id': id, index, isActive: active };
    }

    /**
     * pointer over a sector drives the item tooltip (recharts' useMouseEnterItemDispatch)
     */
    function hover(entry: PieSectorItem, index: number) {
        return (element: SVGGElement) => {
            const offs = [on(element, 'mouseenter', () => chart.setItemHover(String(index), dataKey, id, entry.tooltipPosition)), on(element, 'mouseleave', () => chart.clearItemHover())];
            return () => {
                for (const off of offs) off();
            };
        };
    }

    /**
     * define effect
     *
     * Start a new run whenever the sector geometry changes; the clock only writes its state from animation frames.
     */
    $effect(() => animation.track(sectors));
    onDestroy(() => animation.destroy());
</script>

{#snippet sector(entry: PieSectorItem, index: number)}
    {@const active = isActive(index)}
    {@const option = activeShape && active ? activeShape : activeIndex ? inactiveShape : undefined}
    {@const props = shapeProps(entry, index, active)}
    <g class="recharts-layer {active ? 'recharts-active-shape' : 'recharts-shape'}">
        {#if shape}
            {@render shape(props)}
        {:else if typeof option === 'function'}
            {@render option(props)}
        {:else}
            <Sector {...props} {...typeof option === 'object' ? option : {}} />
        {/if}
    </g>
{/snippet}

{#if hide || !step.sectors}
    <!-- recharts' rootTabIndex: the pie layer is focusable, like recharts' markup -->
    <!-- svelte-ignore a11y_no_noninteractive_tabindex -->
    <g tabindex={rootTabIndex} class={['recharts-layer recharts-pie', className]}></g>
{:else}
    <ZIndexLayer {zIndex}>
        <!-- svelte-ignore a11y_no_noninteractive_tabindex -->
        <g tabindex={rootTabIndex} class={['recharts-layer recharts-pie', className]}>
            <g class="recharts-layer">
                {#each step.sectors as entry, index (index)}
                    {#if !(entry.startAngle === 0 && entry.endAngle === 0 && step.sectors.length !== 1)}
                        <g tabindex="-1" class="recharts-layer recharts-pie-sector" {@attach hover(entry, index)}>
                            {@render sector(entry, index)}
                        </g>
                    {/if}
                {/each}
            </g>
            {#if labels}
                <g class="recharts-layer recharts-pie-labels">
                    {#each labels as entry (entry.key)}
                        <ZIndexLayer zIndex={2000}>
                            <g class="recharts-layer">
                                {#if labelLine}
                                    {#if typeof labelLine === 'function'}
                                        {@render labelLine(entry.line)}
                                    {:else}
                                        <Curve
                                            {...svgAttributesOf(entry.line)}
                                            type="linear"
                                            points={entry.line.points}
                                            class={['recharts-pie-label-line', typeof labelLine === 'object' ? labelLine.className : undefined].filter(Boolean).join(' ')}
                                        />
                                    {/if}
                                {/if}
                                {#if typeof label === 'function'}
                                    {@render label(entry.text)}
                                {:else}
                                    <Text
                                        {...svgAttributesOf(entry.text)}
                                        x={entry.text.x}
                                        y={entry.text.y}
                                        fill={entry.text.fill as string | undefined}
                                        textAnchor={entry.text.textAnchor}
                                        alignment-baseline="middle"
                                        class={['recharts-pie-label-text', typeof label === 'object' ? label.className : undefined].filter(Boolean).join(' ')}
                                        value={entry.value}
                                    />
                                {/if}
                            </g>
                        </ZIndexLayer>
                    {/each}
                </g>
            {/if}
        </g>
    </ZIndexLayer>
{/if}
{#if typeof label === 'object' && 'position' in label}
    <LabelList {...label} />
{/if}
{@render children?.()}
