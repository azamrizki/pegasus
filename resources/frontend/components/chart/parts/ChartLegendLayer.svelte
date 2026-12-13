<!--
@component
ChartLegendLayer — the legend of the chart components: shadcn's ChartLegendContent below the chart. Rendered inside a
core chart root. Internal to `components/chart`.
-->
<script lang="ts">
    /**
     * define import
     */
    import { ChartLegend, ChartLegendContent } from '@/frontend/components/ui/chart';

    /**
     * define types
     */
    interface Props {
        /** row field naming the category of a pie / radial row */
        nameKey?: string;
        class?: string;
    }

    /**
     * define props
     */
    let { nameKey, class: className }: Props = $props();
</script>

<ChartLegend>
    {#snippet content(props)}
        <ChartLegendContent {...props} {nameKey} class={className} />
    {/snippet}
</ChartLegend>
