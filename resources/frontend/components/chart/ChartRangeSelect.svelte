<!--
@component
ChartRangeSelect — the period switch of a chart (Last 3 months / 30 days / 7 days), as in shadcn's
chart-area-interactive and dashboard-01. Clicking the pressed item again keeps it.

```svelte
<ChartRangeSelect ranges={[{ value: '7d', label: t('dashboard.range7d') }]} bind:value={range} onchange={reload} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChartRange } from '@/frontend/types/components/chart';

    import { ToggleGroup, ToggleGroupItem } from '@/frontend/components/ui/toggle-group';

    /**
     * define types
     */
    interface Props {
        ranges: ChartRange[];
        value?: string;
        onchange?: (value: string) => void;
        class?: string;
    }

    /**
     * define props
     */
    let { ranges, value = $bindable(ranges[0]?.value ?? ''), onchange, class: className }: Props = $props();

    /**
     * keep one item pressed: the toggle group reports '' when the pressed item is clicked again
     */
    function select(next: string) {
        if (!next || next === value) return;
        value = next;
        onchange?.(next);
    }
</script>

<ToggleGroup type="single" variant="outline" size="sm" class={['app-chart-range', className]} {value} onValueChange={select}>
    {#each ranges as range (range.value)}
        <ToggleGroupItem value={range.value}>{range.label}</ToggleGroupItem>
    {/each}
</ToggleGroup>
