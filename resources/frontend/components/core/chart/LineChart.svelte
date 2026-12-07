<script lang="ts">
    /**
     * define import
     */
    import type { ChartProps } from './types';

    import ChartRoot from './ChartRoot.svelte';

    /**
     * define props
     *
     * recharts' LineChart: a line chart.
     */
    let { ref = $bindable(null), ...rest }: ChartProps = $props();
</script>

<ChartRoot bind:ref chartName="LineChart" defaultTooltipEventType="axis" validateTooltipEventTypes={['axis']} {...rest} />
