<!--
@component
ChartCenterLabel — the big value and its caption in the middle of a donut or radial chart. Rendered inside a Pie or a
PolarRadiusAxis (it reads their view box). `placement="above"` lifts it above the center for a half circle.
Internal to `components/chart`.
-->
<script lang="ts">
    /**
     * define import
     */
    import { Label } from '@/frontend/components/core/chart';

    /**
     * define types
     */
    interface Props {
        value: string;
        caption?: string;
        placement?: 'center' | 'above';
        size?: 'sm' | 'md' | 'lg';
    }

    /**
     * define props
     */
    let { value, caption, placement = 'center', size = 'md' }: Props = $props();
</script>

<Label>
    {#snippet content({ viewBox })}
        {#if viewBox && 'cx' in viewBox && 'cy' in viewBox}
            {@const cy = viewBox.cy || 0}
            {#if placement === 'above'}
                <text class="app-chart-center" data-size={size} x={viewBox.cx} y={cy} text-anchor="middle">
                    <tspan x={viewBox.cx} y={cy - 16} class="app-chart-center-value">{value}</tspan>{#if caption}<tspan x={viewBox.cx} y={cy + 4} class="app-chart-center-caption">{caption}</tspan>{/if}
                </text>
            {:else}
                <text class="app-chart-center" data-size={size} x={viewBox.cx} y={cy} text-anchor="middle" dominant-baseline="middle">
                    <tspan x={viewBox.cx} y={cy} class="app-chart-center-value">{value}</tspan>{#if caption}<tspan x={viewBox.cx} y={cy + 24} class="app-chart-center-caption">{caption}</tspan>{/if}
                </text>
            {/if}
        {/if}
    {/snippet}
</Label>
