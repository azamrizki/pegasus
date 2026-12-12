<!--
@component
ChartFrame — the box of every chart component: an optional toolbar row (range switch) above shadcn's ChartContainer,
sized by `height` (cartesian: fixed height, full width; polar: centred square capped at the height). Without a
height a cartesian chart keeps shadcn's 16:9 box and a polar one a 250px square. Internal to `components/chart`.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';
    import type { Snippet } from 'svelte';

    import { heightStyle } from '@/frontend/lib/chart/utils';

    import { ChartContainer } from '@/frontend/components/ui/chart';

    /**
     * define types
     */
    interface Props {
        config: ChartConfig;
        height?: number | string;
        polar?: boolean;
        class?: string;
        toolbar?: Snippet;
        children: Snippet;
    }

    /**
     * define props
     */
    let { config, height, polar = false, class: className, toolbar, children }: Props = $props();
</script>

<div class={['app-chart', className]}>
    {#if toolbar}
        <div class="app-chart-toolbar">
            {@render toolbar()}
        </div>
    {/if}
    <ChartContainer
        {config}
        class="app-chart-canvas"
        data-shape={polar ? 'polar' : 'cartesian'}
        data-sized={height === undefined ? undefined : ''}
        style={heightStyle(height)}
    >
        {@render children()}
    </ChartContainer>
</div>
