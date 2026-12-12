<script lang="ts">
    /**
     * define import
     */
    import type { PolarChartProps } from '@/frontend/lib/core/chart/polar';

    import PolarChart from './PolarChart.svelte';

    /**
     * define props
     *
     * recharts' RadarChart: a radar (spider) chart.
     */
    let { ref = $bindable(null), ...rest }: PolarChartProps = $props();
</script>

<PolarChart
    bind:ref
    chartName="RadarChart"
    layout="centric"
    startAngle={90}
    endAngle={-270}
    defaultTooltipEventType="axis"
    validateTooltipEventTypes={['axis']}
    {...rest}
/>
