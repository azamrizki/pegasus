<script lang="ts">
    /**
     * define import
     */
    import type { AnimationActive, AnimationEasing, AxisId, Coordinate, CursorProps, DefaultTooltipContentProps, SvgAttributes, TooltipContentProps, TooltipPayloadEntry } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy, untrack } from 'svelte';

    import { prefersReducedMotion } from '@/frontend/lib/core/chart/animation.svelte';
    import { getChartContext } from '@/frontend/lib/core/chart/context';
    import { live } from '@/frontend/lib/core/chart/util';

    import Cursor from './Cursor.svelte';
    import DefaultTooltipContent from './DefaultTooltipContent.svelte';

    /**
     * define types
     */
    interface Props extends Omit<DefaultTooltipContentProps, keyof TooltipContentProps> {
        /** custom content; receives the active payload (the formatting props only go to the default content) */
        content?: Snippet<[TooltipContentProps]>;
        cursor?: boolean | SvgAttributes | Snippet<[CursorProps]>;
        /** true keeps it open, false keeps it closed, undefined follows the pointer */
        active?: boolean;
        defaultIndex?: number | string;
        shared?: boolean;
        trigger?: 'hover' | 'click';
        axisId?: AxisId;
        offset?: number | Coordinate;
        position?: Partial<Coordinate>;
        allowEscapeViewBox?: { x?: boolean; y?: boolean };
        reverseDirection?: { x?: boolean; y?: boolean };
        useTranslate3d?: boolean;
        isAnimationActive?: AnimationActive;
        animationDuration?: number;
        animationEasing?: AnimationEasing;
        wrapperStyle?: string;
        filterNull?: boolean;
        includeHidden?: boolean;
        payloadUniqBy?: boolean | ((entry: TooltipPayloadEntry) => unknown);
        cursorZIndex?: number;
    }

    /**
     * define props
     *
     * Defaults are recharts' defaultTooltipProps.
     */
    let {
        content,
        cursor = true,
        active,
        defaultIndex,
        shared,
        trigger = 'hover',
        axisId = 0,
        offset = 10,
        position,
        allowEscapeViewBox = { x: false, y: false },
        reverseDirection = { x: false, y: false },
        useTranslate3d = false,
        isAnimationActive = 'auto',
        animationDuration = 400,
        animationEasing = 'ease',
        wrapperStyle,
        filterNull = true,
        includeHidden = false,
        payloadUniqBy,
        cursorZIndex,
        ...formatting
    }: Props = $props();

    /**
     * define injection
     */
    const chart = getChartContext();
    untrack(() => {
        chart.tooltipSettings = live(() => ({ shared, trigger, axisId, active, defaultIndex: defaultIndex == null ? undefined : String(defaultIndex) }));
    });
    onDestroy(chart.addHtmlLayer('tooltip', () => wrapper));

    /**
     * define variable
     */
    let box = $state.raw({ width: 0, height: 0 });

    const isActive = $derived(active ?? chart.isTooltipActive);
    const coordinate = $derived(chart.activeCoordinate);
    const label = $derived(chart.tooltipEventType === 'axis' ? chart.activeLabel : undefined);

    /** rows shown (recharts drops empty values and hidden items, then optionally dedupes) */
    const payload = $derived.by(() => {
        let rows = isActive ? (chart.tooltipPayload ?? []) : [];
        if (filterNull && rows.length) {
            rows = rows.filter((entry) => entry.value != null && (entry.hide !== true || includeHidden));
            if (payloadUniqBy) {
                const by = typeof payloadUniqBy === 'function' ? payloadUniqBy : (entry: TooltipPayloadEntry) => entry.dataKey;
                const seen = new Set<unknown>();
                rows = rows.filter((entry) => {
                    const key = by(entry);
                    if (seen.has(key)) return false;
                    seen.add(key);
                    return true;
                });
            }
        }
        return rows;
    });

    const contentProps: TooltipContentProps = $derived({
        payload,
        label,
        active: isActive,
        activeIndex: chart.activeIndex,
        coordinate,
        accessibilityLayer: chart.accessibilityLayer,
    });

    /** where the box goes, flipped to stay inside the plot area (recharts' getTooltipTranslate) */
    const translate = $derived.by(() => {
        if (!(box.height > 0 && box.width > 0 && coordinate)) return undefined;
        const viewBox = { x: chart.offset.left, y: chart.offset.top, width: chart.offset.width, height: chart.offset.height };
        const along = (key: 'x' | 'y') => {
            const fixed = position?.[key];
            if (typeof fixed === 'number') return fixed;
            const gap = typeof offset === 'number' ? offset : offset[key];
            const size = key === 'x' ? box.width : box.height;
            const negative = coordinate[key] - size - (gap > 0 ? gap : 0);
            const positive = coordinate[key] + gap;
            if (allowEscapeViewBox[key]) return reverseDirection[key] ? negative : positive;
            const start = viewBox[key];
            if (reverseDirection[key]) return negative < start ? Math.max(positive, start) : Math.max(negative, start);
            const end = start + (key === 'x' ? viewBox.width : viewBox.height);
            return positive + size > end ? Math.max(negative, start) : Math.max(positive, start);
        };
        return { x: along('x'), y: along('y') };
    });

    const classes = $derived([
        'recharts-tooltip-wrapper',
        translate && coordinate && translate.x >= coordinate.x && 'recharts-tooltip-wrapper-right',
        translate && coordinate && translate.x < coordinate.x && 'recharts-tooltip-wrapper-left',
        translate && coordinate && translate.y >= coordinate.y && 'recharts-tooltip-wrapper-bottom',
        translate && coordinate && translate.y < coordinate.y && 'recharts-tooltip-wrapper-top',
    ]);
    const transition = $derived(
        (isAnimationActive === 'auto' && prefersReducedMotion()) || !isAnimationActive || !isActive ? undefined : `transform ${animationDuration}ms ${animationEasing}`,
    );
    const transform = $derived(translate ? (useTranslate3d ? `translate3d(${translate.x}px, ${translate.y}px, 0)` : `translate(${translate.x}px, ${translate.y}px)`) : undefined);
    const visible = $derived(isActive && payload.length > 0);
    const xmlns: Record<string, string> = { xmlns: 'http://www.w3.org/1999/xhtml' };

    /**
     * keep the last rendered size of the box (recharts' useElementOffset)
     */
    function measure(element: HTMLDivElement) {
        const update = () => {
            const rect = element.getBoundingClientRect();
            if (Math.abs(rect.width - box.width) > 1 || Math.abs(rect.height - box.height) > 1) box = { width: rect.width, height: rect.height };
        };
        const observer = new ResizeObserver(update);
        observer.observe(element);
        return () => observer.disconnect();
    }
</script>

{#snippet wrapper()}
    <div
        {...xmlns}
        tabindex="-1"
        class={classes}
        style:transition
        style:transform
        style:pointer-events="none"
        style:position="absolute"
        style:top="0px"
        style:left="0px"
        style:visibility={visible ? 'visible' : 'hidden'}
        style={wrapperStyle}
        {@attach measure}
    >
        {#if content}
            {@render content(contentProps)}
        {:else}
            <DefaultTooltipContent {...formatting} {...contentProps} />
        {/if}
    </div>
{/snippet}

{#if isActive}
    <Cursor {cursor} {coordinate} {payload} index={chart.activeIndex} zIndex={cursorZIndex} />
{/if}
