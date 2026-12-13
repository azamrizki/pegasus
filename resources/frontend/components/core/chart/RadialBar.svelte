<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { RadialBarSectorItem, RadialBarShapeProps } from '@/frontend/lib/core/chart/polar';
    import type { AnimationActive, AnimationEasing, AxisId, DataKey, GraphicalItemSettings, ItemLabel, LabelListEntry, LegendPayloadEntry, SvgAttributes, TooltipEntrySettings } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy, untrack } from 'svelte';

    import { ChartAnimation } from '@/frontend/lib/core/chart/animation.svelte';
    import { getChartContext, setCellRegistry, setLabelListContext } from '@/frontend/lib/core/chart/context';
    import { computeRadialBarSectors, svgAttributesOf } from '@/frontend/lib/core/chart/polar';
    import { getPolarContext } from '@/frontend/lib/core/chart/polarState.svelte';
    import { getTooltipNameProp, interpolate, live } from '@/frontend/lib/core/chart/util';

    import LabelList from './LabelList.svelte';
    import Sector from './Sector.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    type ShapeOption = boolean | SvgAttributes | Snippet<[RadialBarShapeProps]>;

    interface Props extends SvgAttributes {
        dataKey: DataKey;
        name?: string;
        angleAxisId?: AxisId;
        radiusAxisId?: AxisId;
        stackId?: string | number;
        barSize?: number | string;
        maxBarSize?: number;
        minPointSize?: number;
        cornerRadius?: number | string;
        forceCornerRadius?: boolean;
        cornerIsExternal?: boolean;
        fill?: string;
        stroke?: string;
        strokeWidth?: number | string;
        hide?: boolean;
        legendType?: string;
        tooltipType?: string;
        /** a full-turn track behind every bar */
        background?: ShapeOption;
        shape?: ShapeOption;
        /** the bar under the tooltip */
        activeShape?: ShapeOption;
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
     * Defaults are recharts' defaultRadialBarProps.
     */
    let {
        dataKey,
        name,
        angleAxisId = 0,
        radiusAxisId = 0,
        stackId,
        barSize,
        maxBarSize,
        minPointSize = 0,
        cornerRadius = 0,
        forceCornerRadius = false,
        cornerIsExternal = false,
        fill,
        stroke,
        strokeWidth,
        hide = false,
        legendType = 'rect',
        tooltipType,
        background = false,
        shape,
        activeShape,
        label = false,
        isAnimationActive = 'auto',
        animationBegin = 0,
        animationDuration = 1500,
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
    const polar = getPolarContext();
    const uid = $props.id();
    const id = `recharts-radialBar-${uid}`;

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
    /** what the layout needs to know about this bar (no tooltip or legend, which depend on the layout) */
    const geometrySettings = $derived({
        id,
        type: 'radialBar' as const,
        dataKey,
        data: undefined,
        hide,
        xAxisId: 0,
        yAxisId: 0,
        angleAxisId,
        radiusAxisId,
        stackId: stackId == null ? undefined : String(stackId),
        barSize,
        maxBarSize,
        minPointSize,
        baseValue: undefined,
        connectNulls: false,
        hasCustomShape: !!shape,
    });

    /** one legend item per data row (recharts' selectRadialBarLegendPayload) */
    const legendPayload: LegendPayloadEntry[] = $derived(
        chart.data.map((entry) => {
            const row = (entry ?? {}) as Record<string, unknown>;
            return { type: legendType, value: row.name as string | undefined, color: row.fill as string | undefined, payload: entry };
        }),
    );

    /** every bar after layout, with Cell overrides */
    const sectors: RadialBarSectorItem[] = $derived(
        polar.model && !hide
            ? computeRadialBarSectors(
                  polar.input,
                  polar.model,
                  geometrySettings,
                  cells.map((cell) => cell.props),
              )
            : [],
    );

    /** tooltip rows come from the bars (a getter, so registering doesn't depend on the layout) */
    const tooltip: TooltipEntrySettings = {
        get dataDefinedOnItem() {
            return sectors;
        },
        getPosition: () => undefined,
        get settings() {
            return { graphicalItemId: id, stroke, strokeWidth, fill, nameKey: undefined, dataKey, name: getTooltipNameProp(name, dataKey), hide, type: tooltipType, color: fill, unit: '' };
        },
    };
    const settings: GraphicalItemSettings = $derived({ ...geometrySettings, legendPayload, tooltip });
    onDestroy(chart.addItem(live(() => settings)));

    const animation = new ChartAnimation<RadialBarSectorItem[]>(() => ({ isAnimationActive, animationBegin, animationDuration, animationEasing }));

    /** the bars to draw this frame: each one sweeps from its start angle, or morphs from the previous run */
    const step = $derived.by(() => {
        const { from, t } = animation.frame(sectors);
        if (t === 1) return { sectors, t };
        const result = sectors.map((entry, index) => {
            const prev = from?.[index];
            if (prev) return { ...entry, startAngle: interpolate(prev.startAngle, entry.startAngle, t), endAngle: interpolate(prev.endAngle, entry.endAngle, t) };
            return { ...entry, endAngle: interpolate(entry.startAngle, entry.endAngle, t) };
        });
        return { sectors: result, t };
    });

    /** the RadialBar's own svg props (recharts' baseProps); its class goes on the layer, not the bars */
    const baseProps = $derived({ ...rest, fill, stroke, strokeWidth, name });
    const activeIndex = $derived(chart.activeIndex);

    /** polar label boxes for LabelList children, while the bars are at rest */
    const labelEntries: LabelListEntry[] | undefined = $derived(
        step.t === 1
            ? sectors.map((sector) => ({
                  value: sector.value,
                  payload: sector.payload,
                  parentViewBox: undefined,
                  viewBox: { cx: sector.cx, cy: sector.cy, innerRadius: sector.innerRadius, outerRadius: sector.outerRadius, startAngle: sector.startAngle, endAngle: sector.endAngle, clockWise: false },
                  fill: sector.fill as string | undefined,
              }))
            : undefined,
    );
    setLabelListContext(() => labelEntries);

    /**
     * props a bar gets: the item's svg props, then the bar (its data fields included), then the hover handlers
     */
    function sectorProps(entry: RadialBarSectorItem, index: number, active: boolean): RadialBarShapeProps {
        return {
            ...baseProps,
            cornerRadius: typeof cornerRadius === 'string' ? parseInt(cornerRadius, 10) : cornerRadius,
            ...entry,
            onmouseenter: () => chart.setItemHover(String(index), dataKey, id, undefined),
            onmouseleave: () => chart.clearItemHover(),
            forceCornerRadius,
            cornerIsExternal,
            index,
            isActive: active,
            class: 'recharts-radial-bar-sector',
        };
    }

    /**
     * props a background track gets
     */
    function backgroundProps(entry: RadialBarSectorItem, index: number): RadialBarShapeProps {
        const { value: _value, background: box, ...others } = entry;
        const custom = typeof background === 'object' ? background : {};
        return {
            cornerRadius: typeof cornerRadius === 'string' ? parseInt(cornerRadius, 10) : cornerRadius,
            ...others,
            fill: '#eee',
            ...box,
            ...custom,
            value: undefined,
            index,
            isActive: false,
            class: ['recharts-radial-bar-background-sector', typeof custom.className === 'string' ? custom.className : undefined].filter(Boolean).join(' '),
        } as RadialBarShapeProps;
    }

    /**
     * define effect
     *
     * Start a new run whenever the bar geometry changes; the clock only writes its state from animation frames.
     */
    $effect(() => animation.track(sectors));
    onDestroy(() => animation.destroy());
</script>

{#snippet bar(props: RadialBarShapeProps, option: ShapeOption | undefined)}
    <g class="recharts-layer {props.isActive ? 'recharts-active-shape' : 'recharts-shape'}">
        {#if typeof option === 'function'}
            {@render option(props)}
        {:else}
            <Sector {...props} {...typeof option === 'object' ? option : {}} />
        {/if}
    </g>
{/snippet}

{#if !hide}
    <ZIndexLayer {zIndex}>
        <g class={['recharts-layer recharts-area', className]}>
            {#if background}
                <g class="recharts-layer recharts-radial-bar-background">
                    <ZIndexLayer zIndex={typeof background === 'object' && typeof background.zIndex === 'number' ? background.zIndex : -50}>
                        {#each step.sectors as entry, index (index)}
                            {#if entry.background}
                                {@render bar(backgroundProps(entry, index), background)}
                            {/if}
                        {/each}
                    </ZIndexLayer>
                </g>
            {/if}
            <g class="recharts-layer recharts-radial-bar-sectors">
                {#each step.sectors as entry, index (index)}
                    {@const active = !!activeShape && activeIndex === String(index)}
                    {#if active}
                        <ZIndexLayer zIndex={1000}>
                            {@render bar(sectorProps(entry, index, true), activeShape)}
                        </ZIndexLayer>
                    {:else}
                        {@render bar(sectorProps(entry, index, false), shape)}
                    {/if}
                {/each}
            </g>
        </g>
    </ZIndexLayer>
{/if}
{#if label}
    <LabelList {...typeof label === 'object' ? label : {}} content={typeof label === 'function' ? label : undefined} />
{/if}
{@render children?.()}
