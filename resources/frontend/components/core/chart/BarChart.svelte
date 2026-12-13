<script lang="ts">
    /**
     * define import
     */
    import type { ChartProps } from '@/frontend/types/components/core/chart';

    import ChartRoot from './ChartRoot.svelte';

    /**
     * define props
     *
     * recharts' BarChart: a vertical or horizontal bar chart.
     */
    let { ref = $bindable(null), ...rest }: ChartProps = $props();
</script>

<ChartRoot bind:ref chartName="BarChart" defaultTooltipEventType="axis" validateTooltipEventTypes={['axis', 'item']} {...rest} />
