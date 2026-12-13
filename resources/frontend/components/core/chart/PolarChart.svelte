<script lang="ts">
    /**
     * define import
     */
    import type { PolarChartProps } from '@/frontend/lib/core/chart/polar';
    import type { ChartName } from '@/frontend/types/components/core/chart';

    import ChartRoot from './ChartRoot.svelte';
    import PolarRoot from './PolarRoot.svelte';

    /**
     * define types
     */
    interface Props extends PolarChartProps {
        chartName: ChartName;
    }

    /**
     * define props
     *
     * recharts' PolarChart, the base of PieChart, RadarChart and RadialBarChart. Defaults are recharts'
     * defaultPolarChartProps; each chart passes its own layout and angles.
     */
    let {
        cx = '50%',
        cy = '50%',
        startAngle = 0,
        endAngle = 360,
        innerRadius = 0,
        outerRadius = '80%',
        layout = 'radial',
        ref = $bindable(null),
        children,
        ...rest
    }: Props = $props();
</script>

<ChartRoot bind:ref {layout} {...rest}>
    <PolarRoot {cx} {cy} {startAngle} {endAngle} {innerRadius} {outerRadius}>
        {@render children?.()}
    </PolarRoot>
</ChartRoot>
