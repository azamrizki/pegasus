<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { onDestroy } from 'svelte';

    import { getChartContext } from '@/frontend/lib/core/chart/context';

    /**
     * define types
     */
    interface Props {
        /** layer to draw into; 0 draws in place, like recharts */
        zIndex: number;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { zIndex, children }: Props = $props();

    /**
     * define injection
     *
     * Non-zero layers hand their content to the chart root, which draws it inside
     * `<g class="recharts-zIndex-layer_N">` (recharts' ZIndexLayer portal).
     */
    const chart = getChartContext();
    const unregister = chart.addLayer(
        () => zIndex,
        () => content,
    );
    onDestroy(unregister);
</script>

{#snippet content()}
    {#if zIndex !== 0}
        {@render children?.()}
    {/if}
{/snippet}

{#if zIndex === 0}
    {@render children?.()}
{/if}
