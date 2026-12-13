<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { DataKey, LabelContentProps, LabelListEntry, LabelPosition, SvgAttributes } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { getLabelListContext, hasLabelListContext } from '@/frontend/lib/core/chart/context';
    import { getValueByDataKey, isNullish } from '@/frontend/lib/core/chart/util';

    import Label from './Label.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props extends SvgAttributes {
        dataKey?: DataKey;
        valueAccessor?: (entry: LabelListEntry, index: number) => unknown;
        position?: LabelPosition;
        offset?: number;
        angle?: number;
        formatter?: (label: any) => unknown;
        content?: Snippet<[LabelContentProps]>;
        textBreakAll?: boolean;
        id?: string;
        fill?: string;
        zIndex?: number;
        class?: string;
    }

    /**
     * define props
     *
     * recharts' LabelList: one Label per entry of the graphical item around it (Bar, Line, Area, later Pie...).
     */
    let { dataKey, valueAccessor = defaultAccessor, id, textBreakAll, fill, zIndex = 2000, ...rest }: Props = $props();

    /**
     * define injection
     *
     * The item hands its entries over while it is not animating; undefined hides the labels.
     */
    const entries = hasLabelListContext() ? getLabelListContext() : () => undefined;

    /**
     * define variable
     */
    const data = $derived(entries());

    /**
     * last value of a stacked [start, end] pair, else the value itself
     */
    function defaultAccessor(entry: LabelListEntry): unknown {
        return Array.isArray(entry.value) ? entry.value[entry.value.length - 1] : entry.value;
    }
</script>

{#if data?.length}
    <ZIndexLayer {zIndex}>
        <g class="recharts-layer recharts-label-list">
            {#each data as entry, index (index)}
                <Label
                    x={entry.x}
                    y={entry.y}
                    width={entry.width}
                    height={entry.height}
                    {...rest}
                    id={isNullish(id) ? undefined : `${id}-${index}`}
                    fill={fill ?? entry.fill}
                    parentViewBox={entry.parentViewBox}
                    value={isNullish(dataKey) ? valueAccessor(entry, index) : getValueByDataKey(entry.payload, dataKey)}
                    {textBreakAll}
                    viewBox={entry.viewBox}
                    {index}
                    zIndex={0}
                />
            {/each}
        </g>
    </ZIndexLayer>
{/if}
