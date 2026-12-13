<script lang="ts">
    /**
     * define import
     */
    import type { ChartProps } from '@/frontend/types/components/core/chart';

    import ChartRoot from './ChartRoot.svelte';

    /**
     * define props
     *
     * recharts' ComposedChart: a chart mixing bars, lines and areas.
     */
    let { ref = $bindable(null), ...rest }: ChartProps = $props();
</script>

<ChartRoot bind:ref chartName="ComposedChart" defaultTooltipEventType="axis" validateTooltipEventTypes={['axis']} {...rest} />
