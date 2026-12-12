<script lang="ts">
    /**
     * define import
     */
    import type { DefaultTooltipContentProps, TooltipPayloadEntry } from '@/frontend/types/components/core/chart';

    import { sortBy } from '@/frontend/lib/core/chart/util';

    /**
     * define props
     *
     * recharts' DefaultTooltipContent: the plain box used when a Tooltip has no `content`.
     */
    let {
        payload,
        label,
        separator = ' : ',
        formatter,
        labelFormatter,
        itemSorter = 'name',
        contentStyle = '',
        itemStyle = '',
        labelStyle = '',
        labelClassName,
        wrapperClassName,
        accessibilityLayer,
    }: DefaultTooltipContentProps = $props();

    /**
     * define variable
     */
    const items = $derived.by(() => {
        const sorter = itemSorter;
        const sorted = typeof sorter === 'function' ? sortBy(payload, sorter) : sortBy(payload, (entry) => entry[sorter as keyof TooltipPayloadEntry]);
        return sorted
            .map((entry, i) => {
                if (entry.type === 'none') return undefined;
                let value: unknown = entry.value;
                let name: unknown = entry.name;
                const finalFormatter = formatter;
                if (finalFormatter && value != null && name != null) {
                    const formatted = finalFormatter(value, name, entry, i, payload);
                    if (Array.isArray(formatted)) [value, name] = formatted;
                    else if (formatted != null) value = formatted;
                    else return undefined;
                }
                return { entry, value, name, i };
            })
            .filter((item) => item != null);
    });
    const hasLabel = $derived(label != null && label !== '');
    const finalLabel = $derived(hasLabel && labelFormatter && payload ? labelFormatter(label, payload) : label);
</script>

<div
    class={['recharts-default-tooltip', wrapperClassName]}
    style="margin: 0px; padding: 10px; background-color: rgb(255, 255, 255); border: 1px solid rgb(204, 204, 204); white-space: nowrap; {contentStyle}"
    role={accessibilityLayer ? 'status' : undefined}
    aria-live={accessibilityLayer ? 'assertive' : undefined}
>
    <p class={['recharts-tooltip-label', labelClassName]} style="margin: 0px; {labelStyle}">{hasLabel ? finalLabel : ''}</p>
    {#if items.length}
        <ul class="recharts-tooltip-item-list" style="padding: 0px; margin: 0px;">
            {#each items as { entry, value, name, i } (`tooltip-item-${i}`)}
                <li class="recharts-tooltip-item" style="display: block; padding-top: 4px; padding-bottom: 4px; color: {entry.color || '#000'}; {itemStyle}">
                    {#if name != null}<span class="recharts-tooltip-item-name">{name}</span><span class="recharts-tooltip-item-separator">{separator}</span>{/if}<span
                        class="recharts-tooltip-item-value">{value}</span
                    ><span class="recharts-tooltip-item-unit">{entry.unit || ''}</span>
                </li>
            {/each}
        </ul>
    {/if}
</div>
