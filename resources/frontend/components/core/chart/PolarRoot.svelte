<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { onDestroy, untrack } from 'svelte';

    import { getChartContext, setLabelViewBoxContext } from '@/frontend/lib/core/chart/context';
    import { PolarState, setPolarContext } from '@/frontend/lib/core/chart/polarState.svelte';

    /**
     * define types
     */
    interface Props {
        cx: number | string;
        cy: number | string;
        startAngle: number;
        endAngle: number;
        innerRadius: number | string;
        outerRadius: number | string;
        children?: Snippet;
    }

    /**
     * define props
     *
     * The polar half of recharts' PolarChart (ReportPolarOptions + PolarViewBoxContext): creates the
     * PolarState of the chart around it and draws the chart's children.
     */
    let { cx, cy, startAngle, endAngle, innerRadius, outerRadius, children }: Props = $props();

    /**
     * define injection
     *
     * A bare <Label> anywhere in the chart is placed against the chart's polar box.
     */
    const chart = getChartContext();
    const polar = new PolarState(chart, () => ({ cx, cy, startAngle, endAngle, innerRadius, outerRadius }));
    untrack(() => (chart.polar = polar));
    onDestroy(() => {
        if (chart.polar === polar) chart.polar = undefined;
    });
    setPolarContext(polar);
    setLabelViewBoxContext(() => polar.viewBox);
</script>

{@render children?.()}
