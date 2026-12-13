<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { hasResponsiveSize, setResponsiveSize } from '@/frontend/lib/core/chart/context';
    import { isPercent } from '@/frontend/lib/core/chart/util';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        width?: number | string;
        height?: number | string;
        aspect?: number;
        minWidth?: number | string;
        minHeight?: number | string;
        maxHeight?: number;
        /** size used until the container is measured */
        initialDimension?: { width: number; height: number };
        onResize?: (width: number, height: number) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        width = '100%',
        height = '100%',
        aspect,
        minWidth = 0,
        minHeight,
        maxHeight,
        initialDimension = { width: -1, height: -1 },
        onResize,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     *
     * A ResponsiveContainer inside another one adds no layer of its own (recharts does the same).
     */
    const nested = hasResponsiveSize();

    /**
     * define variable
     */
    // svelte-ignore state_referenced_locally
    let measured = $state.raw({ width: initialDimension.width, height: initialDimension.height });

    /** chart size from the container size, the fixed props and the aspect ratio (recharts' calculateChartDimensions) */
    const size = $derived.by(() => {
        let w = isPercent(width) ? measured.width : Number(width);
        let h = isPercent(height) ? measured.height : Number(height);
        if (aspect && aspect > 0) {
            if (w) h = w / aspect;
            else if (h) w = h * aspect;
            if (maxHeight && h > maxHeight) h = maxHeight;
        }
        return { width: w, height: h };
    });
    const fixed = $derived(!isPercent(width) && !isPercent(height));
    const acceptable = $derived(size.width > 0 && size.height > 0);

    if (!nested) setResponsiveSize(() => size);

    /**
     * css size of a dimension prop
     */
    function cssSize(value: number | string | undefined): string | undefined {
        if (value == null) return undefined;
        return typeof value === 'number' ? `${value}px` : value;
    }

    /**
     * zero-size, overflow-visible inner div so the chart can shrink with its container (recharts' getInnerDivStyle)
     */
    const inner = $derived.by(() => {
        const w = isPercent(width);
        const h = isPercent(height);
        if (w && h) return 'width:0;height:0;overflow:visible';
        if (w) return 'width:0;overflow-x:visible';
        if (h) return 'height:0;overflow-y:visible';
        return '';
    });

    /**
     * measure the container on every resize
     */
    function observe(element: HTMLDivElement) {
        const update = (w: number, h: number) => {
            const next = { width: Math.round(w), height: Math.round(h) };
            if (next.width !== measured.width || next.height !== measured.height) measured = next;
            onResize?.(w, h);
        };
        const observer = new ResizeObserver(([entry]) => {
            if (entry) update(entry.contentRect.width, entry.contentRect.height);
        });
        observer.observe(element);
        return () => observer.disconnect();
    }
</script>

{#if nested}
    {@render children?.()}
{:else if fixed}
    {#if acceptable}
        {@render children?.()}
    {/if}
{:else}
    <div
        bind:this={ref}
        class={['recharts-responsive-container', className]}
        style:width={cssSize(width)}
        style:height={cssSize(height)}
        style:min-width={cssSize(minWidth)}
        style:min-height={cssSize(minHeight)}
        style:max-height={cssSize(maxHeight)}
        {...rest}
        {@attach observe}
    >
        <div style={inner}>
            {#if acceptable}
                {@render children?.()}
            {/if}
        </div>
    </div>
{/if}
