<script lang="ts">
    /**
     * define import
     */
    import type { LegendContentProps, LegendPayloadEntry, LegendSettings } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { onDestroy, untrack } from 'svelte';

    import { getChartContext } from '@/frontend/lib/core/chart/context';
    import { live } from '@/frontend/lib/core/chart/util';

    import DefaultLegendContent from './DefaultLegendContent.svelte';

    /**
     * define types
     */
    interface Props {
        content?: Snippet<[LegendContentProps]>;
        layout?: 'horizontal' | 'vertical';
        align?: 'left' | 'center' | 'right';
        verticalAlign?: 'top' | 'middle' | 'bottom';
        iconSize?: number;
        iconType?: string;
        inactiveColor?: string;
        itemSorter?: LegendSettings['itemSorter'];
        formatter?: (value: any, entry: LegendPayloadEntry, index: number) => unknown;
        payloadUniqBy?: boolean | ((entry: LegendPayloadEntry) => unknown);
        width?: number;
        height?: number;
        /** extra css; a left/right/top/bottom here replaces the default placement */
        wrapperStyle?: Partial<Record<'left' | 'right' | 'top' | 'bottom', number | string>> & Record<string, string | number>;
    }

    /**
     * define props
     *
     * Defaults are recharts' legendDefaultProps.
     */
    let {
        content,
        layout = 'horizontal',
        align = 'center',
        verticalAlign = 'bottom',
        iconSize = 14,
        iconType,
        inactiveColor = '#ccc',
        itemSorter = 'value',
        formatter,
        payloadUniqBy,
        width,
        height,
        wrapperStyle,
    }: Props = $props();

    /**
     * define injection
     */
    const chart = getChartContext();
    untrack(() => {
        chart.legendSettings = live(() => ({ layout, align, verticalAlign, itemSorter }));
    });
    onDestroy(chart.addHtmlLayer('legend', () => wrapper));
    onDestroy(() => {
        chart.legendSettings = null;
        chart.legendSize = { width: 0, height: 0 };
    });

    /**
     * define variable
     */
    let box = $state.raw({ width: 0, height: 0 });

    const margin = $derived(chart.margin);
    const maxWidth = $derived(chart.width - (margin.left || 0) - (margin.right || 0));

    /** width or height the legend is given (recharts' getWidthOrHeight) */
    const size = $derived.by((): { width?: number; height?: number } => {
        if (layout === 'vertical' && height != null) return { height };
        if (layout === 'horizontal') return { width: width || maxWidth };
        return {};
    });

    /** default placement against the chart edges (recharts' getDefaultPosition) */
    const placement = $derived.by(() => {
        const result: Record<string, string> = {};
        if (wrapperStyle?.left == null && wrapperStyle?.right == null) {
            if (align === 'center' && layout === 'vertical') result.left = `${(chart.width - box.width) / 2}px`;
            else if (align === 'right') result.right = `${margin.right || 0}px`;
            else result.left = `${margin.left || 0}px`;
        }
        if (wrapperStyle?.top == null && wrapperStyle?.bottom == null) {
            if (verticalAlign === 'middle') result.top = `${(chart.height - box.height) / 2}px`;
            else if (verticalAlign === 'bottom') result.bottom = `${margin.bottom || 0}px`;
            else result.top = `${margin.top || 0}px`;
        }
        return result;
    });

    const style = $derived.by(() => {
        const entries: [string, string | number | undefined][] = [
            ['position', 'absolute'],
            ['width', size.width || width ? `${size.width || width}px` : 'auto'],
            ['height', size.height || height ? `${size.height || height}px` : 'auto'],
            ...Object.entries(placement),
            ...Object.entries(wrapperStyle ?? {}).map(([key, value]): [string, string | number] => [key, typeof value === 'number' ? `${value}px` : value]),
        ];
        return entries
            .filter(([, value]) => value != null)
            .map(([key, value]) => `${key}: ${value};`)
            .join(' ');
    });

    const payload = $derived.by(() => {
        const rows = chart.legendPayload;
        if (!payloadUniqBy) return rows;
        const by = typeof payloadUniqBy === 'function' ? payloadUniqBy : (entry: LegendPayloadEntry) => entry.value;
        const seen = new Set<unknown>();
        return rows.filter((entry) => {
            const key = by(entry);
            if (seen.has(key)) return false;
            seen.add(key);
            return true;
        });
    });

    const contentProps: LegendContentProps = $derived({
        payload,
        layout,
        align,
        verticalAlign,
        iconSize,
        iconType,
        inactiveColor,
        formatter,
        ...size,
        chartWidth: chart.width,
        chartHeight: chart.height,
        margin,
    });

    /**
     * report the rendered size, which the plot area makes room for (recharts' LegendSizeDispatcher)
     */
    function measure(element: HTMLDivElement) {
        const observer = new ResizeObserver(() => {
            const rect = element.getBoundingClientRect();
            if (Math.abs(rect.width - box.width) > 1 || Math.abs(rect.height - box.height) > 1) {
                box = { width: rect.width, height: rect.height };
                chart.legendSize = box;
            }
        });
        observer.observe(element);
        return () => observer.disconnect();
    }
</script>

{#snippet wrapper()}
    <div class="recharts-legend-wrapper" {style} {@attach measure}>
        {#if content}
            {@render content(contentProps)}
        {:else}
            <DefaultLegendContent {...contentProps} />
        {/if}
    </div>
{/snippet}
