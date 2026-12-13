<script lang="ts">
    /**
     * define import
     */
    import type { TooltipContentProps, TooltipPayloadEntry } from '@/frontend/components/core/chart';
    import type { ChartTooltipFormatterProps } from '@/frontend/types/components/ui/chart';
    import type { Snippet } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';

    import { getChartConfig, getPayloadConfigFromPayload } from '@/frontend/lib/ui/chart/context';

    /**
     * define types
     */
    interface Props extends Partial<TooltipContentProps> {
        class?: string;
        indicator?: 'line' | 'dot' | 'dashed';
        hideLabel?: boolean;
        hideIndicator?: boolean;
        /** indicator color for every row, instead of each series' own */
        color?: string;
        nameKey?: string;
        labelKey?: string;
        labelFormatter?: (label: any, payload: TooltipPayloadEntry[]) => unknown;
        labelClassName?: string;
        /** custom row content */
        formatter?: Snippet<[ChartTooltipFormatterProps]>;
    }

    /**
     * define props
     */
    let {
        active = false,
        payload = [],
        label,
        class: className,
        indicator = 'dot',
        hideLabel = false,
        hideIndicator = false,
        color,
        nameKey,
        labelKey,
        labelFormatter,
        labelClassName,
        formatter,
    }: Props = $props();

    /**
     * define injection
     */
    const config = getChartConfig();

    /**
     * define variable
     */
    const items = $derived(payload.filter((item) => item.type !== 'none'));
    const nestLabel = $derived(payload.length === 1 && indicator !== 'dot');

    /** the label row, or undefined when there is none (shadcn's tooltipLabel) */
    const tooltipLabel = $derived.by(() => {
        if (hideLabel || !payload.length) return undefined;
        const [item] = payload;
        const key = `${labelKey ?? item?.dataKey ?? item?.name ?? 'value'}`;
        const itemConfig = getPayloadConfigFromPayload(config(), item, key);
        const value = !labelKey && typeof label === 'string' ? (config()[label]?.label ?? label) : itemConfig?.label;
        if (labelFormatter) return { text: labelFormatter(value, payload) };
        if (!value) return undefined;
        return { text: value };
    });

    /**
     * config entry of one row
     */
    function itemConfigOf(item: TooltipPayloadEntry) {
        return getPayloadConfigFromPayload(config(), item, `${nameKey ?? item.name ?? item.dataKey ?? 'value'}`);
    }
</script>

{#snippet labelRow()}
    {#if tooltipLabel}
        <div class={['ui-chart-tooltip-label', labelClassName]}>{tooltipLabel.text}</div>
    {/if}
{/snippet}

{#if active && payload.length}
    <div class={['ui-chart-tooltip', className]}>
        {#if !nestLabel}
            {@render labelRow()}
        {/if}
        <div class="ui-chart-tooltip-items">
            {#each items as item, index (index)}
                {@const itemConfig = itemConfigOf(item)}
                {@const indicatorColor = color ?? item.payload?.fill ?? item.color}
                <div class="ui-chart-tooltip-item" data-indicator={indicator}>
                    {#if formatter && item.value !== undefined && item.name}
                        {@render formatter({ value: item.value, name: item.name, item, index, payload: item.payload })}
                    {:else}
                        {#if itemConfig?.icon}
                            {#if typeof itemConfig.icon === 'string'}
                                <Icon name={itemConfig.icon} />
                            {:else}
                                <itemConfig.icon />
                            {/if}
                        {:else if !hideIndicator}
                            <div
                                class="ui-chart-tooltip-indicator"
                                data-indicator={indicator}
                                data-nest-label={nestLabel ? '' : undefined}
                                style:--color-bg={indicatorColor}
                                style:--color-border={indicatorColor}
                            ></div>
                        {/if}
                        <div class="ui-chart-tooltip-row" data-nest-label={nestLabel ? '' : undefined}>
                            <div class="ui-chart-tooltip-series">
                                {#if nestLabel}
                                    {@render labelRow()}
                                {/if}
                                <span class="ui-chart-tooltip-name">{itemConfig?.label ?? item.name}</span>
                            </div>
                            {#if item.value != null}
                                <span class="ui-chart-tooltip-value">{typeof item.value === 'number' ? item.value.toLocaleString() : String(item.value)}</span>
                            {/if}
                        </div>
                    {/if}
                </div>
            {/each}
        </div>
    </div>
{/if}
