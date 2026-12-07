<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { untrack } from 'svelte';
    import { useIsMobile } from '@/frontend/composables/useIsMobile.svelte';
    import { Area, AreaChart, CartesianGrid, XAxis } from '@/frontend/components/core/chart';
    import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';
    import { ToggleGroup, ToggleGroupItem } from '@/frontend/components/ui/toggle-group';

    import { chartData } from './data';

    /**
     * define initialization
     */
    const mobile = useIsMobile();

    /**
     * define variable
     *
     * Like shadcn's effect, the range switches to the last 7 days when the viewport is or becomes mobile, and the
     * toggle group and the select change it freely in between.
     */
    const chartConfig = {
        visitors: { label: 'Visitors' },
        desktop: { label: 'Desktop', color: 'var(--primary)' },
        mobile: { label: 'Mobile', color: 'var(--primary)' },
    } satisfies ChartConfig;

    let timeRange = $state(untrack(() => mobile.matches) ? '7d' : '90d');
    let wasMobile = untrack(() => mobile.matches);

    const filteredData = $derived(
        chartData.filter((item) => {
            const date = new Date(item.date);
            const referenceDate = new Date('2024-06-30');
            let daysToSubtract = 90;
            if (timeRange === '30d') {
                daysToSubtract = 30;
            } else if (timeRange === '7d') {
                daysToSubtract = 7;
            }
            const startDate = new Date(referenceDate);
            startDate.setDate(startDate.getDate() - daysToSubtract);
            return date >= startDate;
        }),
    );

    /**
     * switch to the last 7 days when the viewport becomes mobile
     */
    function handleResize() {
        if (mobile.matches && !wasMobile) timeRange = '7d';
        wasMobile = mobile.matches;
    }

    /**
     * short "Apr 1" date of an ISO date string
     */
    function formatDate(value: string): string {
        return new Date(value).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }
</script>

<svelte:window onresize={handleResize} />

<Card class="@container/card">
    <CardHeader>
        <CardTitle>Total Visitors</CardTitle>
        <CardDescription>
            <span class="hidden @[540px]/card:block">Total for the last 3 months</span>
            <span class="@[540px]/card:hidden">Last 3 months</span>
        </CardDescription>
        <CardAction>
            <ToggleGroup type="single" bind:value={timeRange} variant="outline" class="hidden *:data-[slot=toggle-group-item]:px-4! @[767px]/card:flex">
                <ToggleGroupItem value="90d">Last 3 months</ToggleGroupItem>
                <ToggleGroupItem value="30d">Last 30 days</ToggleGroupItem>
                <ToggleGroupItem value="7d">Last 7 days</ToggleGroupItem>
            </ToggleGroup>
            <Select bind:value={timeRange}>
                <SelectTrigger
                    class="flex w-40 **:data-[slot=select-value]:block **:data-[slot=select-value]:truncate @[767px]/card:hidden"
                    size="sm"
                    aria-label="Select a value"
                >
                    <SelectValue placeholder="Last 3 months" />
                </SelectTrigger>
                <SelectContent class="rounded-xl">
                    <SelectItem value="90d" class="rounded-lg">Last 3 months</SelectItem>
                    <SelectItem value="30d" class="rounded-lg">Last 30 days</SelectItem>
                    <SelectItem value="7d" class="rounded-lg">Last 7 days</SelectItem>
                </SelectContent>
            </Select>
        </CardAction>
    </CardHeader>
    <CardContent class="px-2 pt-4 sm:px-6 sm:pt-6">
        <ChartContainer config={chartConfig} class="aspect-auto h-[250px] w-full">
            <AreaChart data={filteredData}>
                <defs>
                    <linearGradient id="fillDesktop" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stop-color="var(--color-desktop)" stop-opacity={1.0} />
                        <stop offset="95%" stop-color="var(--color-desktop)" stop-opacity={0.1} />
                    </linearGradient>
                    <linearGradient id="fillMobile" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stop-color="var(--color-mobile)" stop-opacity={0.8} />
                        <stop offset="95%" stop-color="var(--color-mobile)" stop-opacity={0.1} />
                    </linearGradient>
                </defs>
                <CartesianGrid vertical={false} />
                <XAxis dataKey="date" tickLine={false} axisLine={false} tickMargin={8} minTickGap={32} tickFormatter={formatDate} />
                <ChartTooltip cursor={false}>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} labelFormatter={formatDate} indicator="dot" />
                    {/snippet}
                </ChartTooltip>
                <Area dataKey="mobile" type="natural" fill="url(#fillMobile)" stroke="var(--color-mobile)" stackId="a" />
                <Area dataKey="desktop" type="natural" fill="url(#fillDesktop)" stroke="var(--color-desktop)" stackId="a" />
            </AreaChart>
        </ChartContainer>
    </CardContent>
</Card>
