<script lang="ts">
    /**
     * define import
     */
    import type { ChartName, ChartProps } from '@/frontend/types/components/core/chart';

    import { on } from 'svelte/events';

    import { getResponsiveSize, hasResponsiveSize, setChartContext } from '@/frontend/lib/core/chart/context';
    import { ChartState } from '@/frontend/lib/core/chart/state.svelte';

    /**
     * define types
     */
    interface Props extends ChartProps {
        chartName: ChartName;
    }

    /**
     * define props
     */
    let {
        chartName,
        layout = 'horizontal',
        data,
        width: widthProp,
        height: heightProp,
        margin,
        barCategoryGap = '10%',
        barGap = 4,
        barSize,
        maxBarSize,
        stackOffset = 'none',
        reverseStackOrder = false,
        baseValue,
        accessibilityLayer = true,
        title,
        desc,
        defaultTooltipEventType = 'axis',
        validateTooltipEventTypes = ['axis'],
        ref = $bindable(null),
        class: className,
        style,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const responsive = hasResponsiveSize() ? getResponsiveSize() : undefined;

    /**
     * define variable
     */
    const width = $derived.by(() => {
        const size = responsive?.().width ?? 0;
        return size > 0 ? size : (widthProp ?? 0);
    });
    const height = $derived.by(() => {
        const size = responsive?.().height ?? 0;
        return size > 0 ? size : (heightProp ?? 0);
    });
    const uid = $props.id();
    const chart = new ChartState(
        () => ({
            chartName,
            layout,
            width,
            height,
            data,
            margin,
            barCategoryGap,
            barGap,
            barSize,
            maxBarSize,
            stackOffset,
            reverseStackOrder,
            baseValue,
            accessibilityLayer,
            defaultTooltipEventType,
            validateTooltipEventTypes,
        }),
        `recharts${uid}`,
    );
    setChartContext(chart);

    const negative = $derived(chart.zIndexes.filter((z) => z < 0));
    const positive = $derived(chart.zIndexes.filter((z) => z > 0));
    const tooltipLayers = $derived(chart.htmlLayers.filter((entry) => entry.slot === 'tooltip'));
    const legendLayers = $derived(chart.htmlLayers.filter((entry) => entry.slot === 'legend'));
    const valid = $derived(width > 0 && height > 0);
    /** recharts writes the size as (non-standard) div attributes too */
    const sizeAttributes: Record<string, unknown> = $derived({ width: width || undefined, height: height || undefined });

    /**
     * Keep the wrapper element for pointer math and listen on it the way recharts' RechartsWrapper does.
     * Listeners go through an attachment so the wrapper stays a plain div (no role), like recharts' markup.
     */
    function wrapper(element: HTMLDivElement) {
        chart.wrapper = element;
        const offs = [
            on(element, 'click', (event) => chart.handleClick(event)),
            on(element, 'mouseenter', (event) => chart.handleMouseMove(event)),
            on(element, 'mousemove', (event) => chart.handleMouseMove(event)),
            on(element, 'mouseleave', () => chart.handleMouseLeave()),
            on(element, 'touchmove', (event) => {
                const touch = event.changedTouches[0];
                if (touch) chart.handleMouseMove(touch);
            }),
            on(element, 'focusin', () => chart.handleFocus()),
            on(element, 'focusout', () => chart.handleBlur()),
            on(element, 'keydown', (event) => chart.handleKeyDown(event)),
        ];
        return () => {
            for (const off of offs) off();
            if (chart.wrapper === element) chart.wrapper = null;
        };
    }
</script>

{#snippet layer(z: number)}
    <g tabindex="-1" class="recharts-zIndex-layer_{z}">
        {#each chart.layers as entry (entry.id)}
            {#if entry.zIndex === z}
                {@render entry.snippet()}
            {/if}
        {/each}
    </g>
{/snippet}

<div
    bind:this={ref}
    {...sizeAttributes}
    class={['recharts-wrapper', className]}
    style:position="relative"
    style:cursor="default"
    style:width={width ? `${width}px` : undefined}
    style:height={height ? `${height}px` : undefined}
    {style}
    {...rest}
    {@attach wrapper}
>
    {#each tooltipLayers as entry (entry.id)}
        {@render entry.snippet()}
    {/each}
    {#each legendLayers as entry (entry.id)}
        {@render entry.snippet()}
    {/each}
    {#if valid}
        <!-- recharts accessibilityLayer: the surface takes focus for keyboard tooltips -->
        <!-- svelte-ignore a11y_no_noninteractive_tabindex -->
        <svg
            role={accessibilityLayer ? 'application' : undefined}
            tabindex={accessibilityLayer ? 0 : undefined}
            class="recharts-surface"
            {width}
            {height}
            viewBox="0 0 {width} {height}"
            style="width: 100%; height: 100%; display: block;"
        >
            <title>{title}</title>
            <desc>{desc}</desc>
            {#each negative as z (z)}
                {@render layer(z)}
            {/each}
            {#if chart.isCartesian}
                <defs>
                    <clipPath id={chart.clipPathId}>
                        <rect x={chart.offset.left} y={chart.offset.top} height={chart.offset.height} width={chart.offset.width} />
                    </clipPath>
                </defs>
            {/if}
            {@render children?.()}
            {#each positive as z (z)}
                {@render layer(z)}
            {/each}
        </svg>
    {/if}
</div>
