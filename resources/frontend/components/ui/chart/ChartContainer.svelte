<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/types/components/ui/chart';
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { ResponsiveContainer } from '@/frontend/components/core/chart';

    import { setChartConfig } from '@/frontend/lib/ui/chart/context';

    import ChartStyle from './ChartStyle.svelte';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        config: ChartConfig;
        initialDimension?: { width: number; height: number };
        ref?: HTMLDivElement | null;
        /** a BarChart / LineChart / AreaChart ... */
        children?: Snippet;
    }

    /**
     * define props
     */
    let { id, config, initialDimension = { width: 320, height: 200 }, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    setChartConfig(() => config);

    /**
     * define variable
     */
    const uid = $props.id();
    const chartId = $derived(`chart-${id ?? uid}`);
</script>

<div bind:this={ref} data-slot="chart" data-chart={chartId} class={['ui-chart', className]} {...rest}>
    <ChartStyle id={chartId} {config} />
    <ResponsiveContainer {initialDimension}>
        {@render children?.()}
    </ResponsiveContainer>
</div>
