<script lang="ts">
    /**
     * define import
     */
    import type { LegendContentProps } from '@/frontend/components/core/chart';

    import { Icon } from '@/frontend/components/ui/icon';

    import { getChartConfig, getPayloadConfigFromPayload } from '@/frontend/lib/ui/chart/context';

    /**
     * define types
     */
    interface Props extends Partial<LegendContentProps> {
        class?: string;
        hideIcon?: boolean;
        nameKey?: string;
    }

    /**
     * define props
     */
    let { payload = [], verticalAlign = 'bottom', class: className, hideIcon = false, nameKey }: Props = $props();

    /**
     * define injection
     */
    const config = getChartConfig();

    /**
     * define variable
     */
    const items = $derived(payload.filter((item) => item.type !== 'none'));
</script>

{#if payload.length}
    <div class={['ui-chart-legend', className]} data-vertical-align={verticalAlign}>
        {#each items as item, index (index)}
            {@const itemConfig = getPayloadConfigFromPayload(config(), item, `${nameKey ?? item.dataKey ?? 'value'}`)}
            <div class="ui-chart-legend-item">
                {#if itemConfig?.icon && !hideIcon}
                    {#if typeof itemConfig.icon === 'string'}
                        <Icon name={itemConfig.icon} />
                    {:else}
                        <itemConfig.icon />
                    {/if}
                {:else}
                    <div class="ui-chart-legend-swatch" style:background-color={item.color}></div>
                {/if}
                {itemConfig?.label}
            </div>
        {/each}
    </div>
{/if}
