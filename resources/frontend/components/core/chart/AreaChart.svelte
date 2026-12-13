<script lang="ts">
    /**
     * define import
     */
    import type { ChartProps } from '@/frontend/types/components/core/chart';

    import ChartRoot from './ChartRoot.svelte';

    /**
     * define props
     *
     * recharts' AreaChart: an area chart.
     */
    let { ref = $bindable(null), ...rest }: ChartProps = $props();
</script>

<ChartRoot bind:ref chartName="AreaChart" defaultTooltipEventType="axis" validateTooltipEventTypes={['axis']} {...rest} />
