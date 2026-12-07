<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { Area, AreaChart, CartesianGrid, XAxis } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartLegend, ChartLegendContent, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';

    import { chartData } from './data';

    /**
     * define variable
     */
    const chartConfig = {
        visitors: { label: 'Visitors' },
        desktop: { label: 'Desktop', color: 'var(--chart-1)' },
        mobile: { label: 'Mobile', color: 'var(--chart-2)' },
    } satisfies ChartConfig;

    let timeRange = $state('90d');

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
     * short "Apr 1" date of an ISO date string
     */
    function formatDate(value: string): string {
        return new Date(value).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }
</script>

<Card class="pt-0">
    <CardHeader class="flex items-center gap-2 space-y-0 border-b py-5 sm:flex-row [.border-b]:pb-6">
        <div class="grid flex-1 gap-1">
            <CardTitle>Area Chart - Interactive</CardTitle>
            <CardDescription>Showing total visitors for the last 3 months</CardDescription>
        </div>
        <Select bind:value={timeRange}>
            <SelectTrigger class="hidden w-[160px] rounded-lg sm:ml-auto sm:flex" aria-label="Select a value">
                <SelectValue placeholder="Last 3 months" />
            </SelectTrigger>
            <SelectContent class="rounded-xl">
                <SelectItem value="90d" class="rounded-lg">Last 3 months</SelectItem>
                <SelectItem value="30d" class="rounded-lg">Last 30 days</SelectItem>
                <SelectItem value="7d" class="rounded-lg">Last 7 days</SelectItem>
            </SelectContent>
        </Select>
    </CardHeader>
    <CardContent class="px-2 pt-4 sm:px-6 sm:pt-6">
        <ChartContainer config={chartConfig} class="aspect-auto h-[250px] w-full">
            <AreaChart data={filteredData}>
                <defs>
                    <linearGradient id="fillDesktop" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stop-color="var(--color-desktop)" stop-opacity={0.8} />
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
                <ChartLegend>
                    {#snippet content(props)}
                        <ChartLegendContent {...props} />
                    {/snippet}
                </ChartLegend>
            </AreaChart>
        </ChartContainer>
    </CardContent>
</Card>
