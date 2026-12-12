<script lang="ts">
    /**
     * define import
     */
    import type { PolarChartProps } from '@/frontend/lib/core/chart/polar';

    import PolarChart from './PolarChart.svelte';

    /**
     * define props
     *
     * recharts' RadialBarChart: bars bent around a center.
     */
    let { ref = $bindable(null), ...rest }: PolarChartProps = $props();
</script>

<PolarChart
    bind:ref
    chartName="RadialBarChart"
    layout="radial"
    startAngle={0}
    endAngle={360}
    defaultTooltipEventType="axis"
    validateTooltipEventTypes={['axis', 'item']}
    {...rest}
/>
