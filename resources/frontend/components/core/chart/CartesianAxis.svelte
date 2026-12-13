<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { AxisModel, AxisTickProps, CartesianViewBox, Interval, SvgAttributes, TickItem } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { fontsVersion } from '@/frontend/lib/core/chart/fonts.svelte';
    import { getTicks, toSvgAttributes } from '@/frontend/lib/core/chart/util';

    import Text from './Text.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props {
        axisType: 'xAxis' | 'yAxis';
        model: AxisModel | undefined;
        /** box the tick rule keeps labels inside (the whole chart, like recharts' selectAxisViewBox) */
        viewBox: CartesianViewBox;
        orientation: 'top' | 'bottom' | 'left' | 'right';
        mirror: boolean;
        hide: boolean;
        axisLine: boolean | SvgAttributes;
        tickLine: boolean | SvgAttributes;
        tick: boolean | SvgAttributes | Snippet<[AxisTickProps]>;
        tickSize: number;
        tickMargin: number;
        stroke: string;
        minTickGap: number;
        interval: Interval;
        tickFormatter: ((value: any, index: number) => string) | undefined;
        unit: string | undefined;
        angle: number;
        textAnchor: AxisTickProps['textAnchor'] | undefined;
        zIndex: number;
        class?: string;
        /** extra svg attributes (fontSize, ...) every tick label and line gets */
        attributes: SvgAttributes;
    }

    /**
     * define props
     */
    let {
        axisType,
        model,
        viewBox,
        orientation,
        mirror,
        hide,
        axisLine,
        tickLine,
        tick,
        tickSize,
        tickMargin,
        stroke,
        minTickGap,
        interval,
        tickFormatter,
        unit,
        angle,
        textAnchor: textAnchorProp,
        zIndex,
        class: className,
        attributes,
    }: Props = $props();

    /**
     * define variable
     *
     * Like recharts, the tick rule first runs with the body font, then again with the font size
     * the rendered tick labels really have (read once they are laid out).
     */
    let fontSize = $state('');
    let letterSpacing = $state('');

    const x = $derived(model?.x ?? 0);
    const y = $derived(model?.y ?? 0);
    const width = $derived(model?.width ?? 0);
    const height = $derived(model?.height ?? 0);
    const visible = $derived(!hide && !!model && !(width <= 0 || height <= 0));

    /** svg attributes shared by the line, tick lines and labels (recharts' svgPropertiesNoEvents(props)) */
    const axisAttributes = $derived({ orientation, width, height, x, y, stroke, ...toSvgAttributes(attributes) });

    const ticks: TickItem[] = $derived.by(() => {
        if (!visible || !model) return [];
        fontsVersion();
        return getTicks({ tick, ticks: model.axisTicks, viewBox, minTickGap, orientation, interval, tickFormatter, unit, angle }, fontSize, letterSpacing);
    });

    const textAnchor = $derived.by(() => {
        if (textAnchorProp) return textAnchorProp;
        if (orientation === 'left') return mirror ? 'start' : 'end';
        if (orientation === 'right') return mirror ? 'end' : 'start';
        return 'middle';
    });
    const verticalAnchor = $derived.by(() => {
        if (orientation === 'left' || orientation === 'right') return 'middle';
        if (orientation === 'top') return mirror ? 'start' : 'end';
        return mirror ? 'end' : 'start';
    });

    /** the axis line (recharts' AxisLine) */
    const line = $derived.by(() => {
        if (orientation === 'top' || orientation === 'bottom') {
            const need = +((orientation === 'top' && !mirror) || (orientation === 'bottom' && mirror));
            return { x1: x, y1: y + need * height, x2: x + width, y2: y + need * height };
        }
        const need = +((orientation === 'left' && !mirror) || (orientation === 'right' && mirror));
        return { x1: x + need * width, y1: y, x2: x + need * width, y2: y + height };
    });

    /** tick line and label anchor of every visible tick (recharts' getTickLineCoord) */
    const coords = $derived(
        ticks.map((entry) => {
            const sign = mirror ? -1 : 1;
            const size = entry.tickSize || tickSize;
            const tickCoord = typeof entry.tickCoord === 'number' ? entry.tickCoord : entry.coordinate;
            let x1: number, x2: number, y1: number, y2: number, tx: number, ty: number;
            if (orientation === 'top') {
                x1 = x2 = entry.coordinate;
                y2 = y + +!mirror * height;
                y1 = y2 - sign * size;
                ty = y1 - sign * tickMargin;
                tx = tickCoord;
            } else if (orientation === 'left') {
                y1 = y2 = entry.coordinate;
                x2 = x + +!mirror * width;
                x1 = x2 - sign * size;
                tx = x1 - sign * tickMargin;
                ty = tickCoord;
            } else if (orientation === 'right') {
                y1 = y2 = entry.coordinate;
                x2 = x + +mirror * width;
                x1 = x2 + sign * size;
                tx = x1 + sign * tickMargin;
                ty = tickCoord;
            } else {
                x1 = x2 = entry.coordinate;
                y2 = y + +mirror * height;
                y1 = y2 + sign * size;
                ty = y1 + sign * tickMargin;
                tx = tickCoord;
            }
            return { entry, line: { x1, y1, x2, y2 }, tick: { x: tx, y: ty } };
        }),
    );

    const tickLineAttributes = $derived(typeof tickLine === 'object' ? toSvgAttributes(tickLine) : {});
    const customTickAttributes = $derived(typeof tick === 'object' ? toSvgAttributes(tick) : {});
    const axisLineAttributes = $derived(typeof axisLine === 'object' ? toSvgAttributes(axisLine) : {});

    /**
     * props of one tick label, as recharts hands them to a custom `tick`
     */
    function tickProps(index: number): AxisTickProps {
        const { entry, tick: position } = coords[index];
        return {
            ...axisAttributes,
            verticalAnchor,
            textAnchor,
            stroke: 'none',
            fill: stroke,
            ...position,
            index,
            payload: entry,
            visibleTicksCount: ticks.length,
            tickFormatter,
            angle,
            ...customTickAttributes,
        };
    }

    /**
     * text of one tick label
     */
    function tickValue(entry: TickItem, index: number): string {
        return `${typeof tickFormatter === 'function' ? tickFormatter(entry.value, index) : entry.value}${unit || ''}`;
    }

    /**
     * read the font the tick labels are drawn in, whenever their box changes
     */
    function measure(element: SVGGElement) {
        const observer = new ResizeObserver(() => {
            const first = element.getElementsByClassName('recharts-cartesian-axis-tick-value')[0];
            if (!first) return;
            const style = window.getComputedStyle(first);
            if (style.fontSize !== fontSize) fontSize = style.fontSize;
            if (style.letterSpacing !== letterSpacing) letterSpacing = style.letterSpacing;
        });
        observer.observe(element);
        return () => observer.disconnect();
    }
</script>

{#if visible}
    <ZIndexLayer {zIndex}>
        <g class={['recharts-layer recharts-cartesian-axis', `recharts-${axisType} ${axisType}`, className]}>
            {#if axisLine}
                <line {...axisAttributes} {...axisLineAttributes} fill="none" {...line} class="recharts-cartesian-axis-line" />
            {/if}
            <g class="recharts-cartesian-axis-ticks recharts-{axisType}-ticks">
                {#if coords.length > 0}
                    <ZIndexLayer zIndex={2000}>
                        <g class="recharts-cartesian-axis-tick-labels recharts-{axisType}-tick-labels" {@attach measure}>
                            {#each coords as { entry, tick: position }, index (`${entry.value}-${entry.coordinate}-${entry.tickCoord}`)}
                                <g class="recharts-layer recharts-cartesian-axis-tick-label">
                                    {#if typeof tick === 'function'}
                                        {@render tick({ ...tickProps(index), class: 'recharts-cartesian-axis-tick-value' })}
                                    {:else if tick}
                                        <Text
                                            {...axisAttributes}
                                            stroke="none"
                                            x={position.x}
                                            y={position.y}
                                            class="recharts-cartesian-axis-tick-value"
                                            {textAnchor}
                                            {verticalAnchor}
                                            fill={stroke}
                                            {angle}
                                            {...customTickAttributes}
                                            value={tickValue(entry, index)}
                                        />
                                    {/if}
                                </g>
                            {/each}
                        </g>
                    </ZIndexLayer>
                    <g class="recharts-cartesian-axis-tick-lines recharts-{axisType}-tick-lines">
                        {#each coords as { entry, line: coord } (`${entry.value}-${entry.coordinate}-${entry.tickCoord}`)}
                            <g class="recharts-layer recharts-cartesian-axis-tick">
                                {#if tickLine}
                                    <line {...axisAttributes} fill="none" {...tickLineAttributes} {...coord} class="recharts-cartesian-axis-tick-line" />
                                {/if}
                            </g>
                        {/each}
                    </g>
                {/if}
            </g>
        </g>
    </ZIndexLayer>
{/if}
