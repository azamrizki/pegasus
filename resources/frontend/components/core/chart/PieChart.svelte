<script lang="ts">
    /**
     * define import
     */
    import type { PolarChartProps } from '@/frontend/lib/core/chart/polar';

    import PolarChart from './PolarChart.svelte';

    /**
     * define props
     *
     * recharts' PieChart: a pie or donut chart.
     */
    let { ref = $bindable(null), ...rest }: PolarChartProps = $props();
</script>

<PolarChart
    bind:ref
    chartName="PieChart"
    layout="centric"
    startAngle={0}
    endAngle={360}
    defaultTooltipEventType="item"
    validateTooltipEventTypes={['item']}
    {...rest}
/>
