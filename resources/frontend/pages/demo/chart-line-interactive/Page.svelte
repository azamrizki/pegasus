<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { CartesianGrid, Line, LineChart, XAxis } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';

    import { chartData } from './data';

    /**
     * define variable
     */
    const chartConfig = {
        views: { label: 'Page Views' },
        desktop: { label: 'Desktop', color: 'var(--chart-1)' },
        mobile: { label: 'Mobile', color: 'var(--chart-2)' },
    } satisfies ChartConfig;

    const keys = ['desktop', 'mobile'] as const;

    let activeChart = $state<(typeof keys)[number]>('desktop');

    const total = {
        desktop: chartData.reduce((acc, curr) => acc + curr.desktop, 0),
        mobile: chartData.reduce((acc, curr) => acc + curr.mobile, 0),
    };
</script>

<Card class="py-4 sm:py-0">
    <CardHeader class="flex flex-col items-stretch border-b p-0! sm:flex-row">
        <div class="flex flex-1 flex-col justify-center gap-1 px-6 pb-3 sm:pb-0">
            <CardTitle>Line Chart - Interactive</CardTitle>
            <CardDescription>Showing total visitors for the last 3 months</CardDescription>
        </div>
        <div class="flex">
            {#each keys as chart (chart)}
                <button
                    data-active={activeChart === chart}
                    class="flex flex-1 flex-col justify-center gap-1 border-t px-6 py-4 text-left even:border-l data-[active=true]:bg-muted/50 sm:border-t-0 sm:border-l sm:px-8 sm:py-6"
                    onclick={() => (activeChart = chart)}
                >
                    <span class="text-xs text-muted-foreground">{chartConfig[chart].label}</span>
                    <span class="text-lg leading-none font-bold sm:text-3xl">{total[chart].toLocaleString()}</span>
                </button>
            {/each}
        </div>
    </CardHeader>
    <CardContent class="px-2 sm:p-6">
        <ChartContainer config={chartConfig} class="aspect-auto h-[250px] w-full">
            <LineChart accessibilityLayer data={chartData} margin={{ left: 12, right: 12 }}>
                <CartesianGrid vertical={false} />
                <XAxis
                    dataKey="date"
                    tickLine={false}
                    axisLine={false}
                    tickMargin={8}
                    minTickGap={32}
                    tickFormatter={(value) => new Date(value).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}
                />
                <ChartTooltip>
                    {#snippet content(props)}
                        <ChartTooltipContent
                            {...props}
                            class="w-[150px]"
                            nameKey="views"
                            labelFormatter={(value) => new Date(value).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                        />
                    {/snippet}
                </ChartTooltip>
                <Line dataKey={activeChart} type="monotone" stroke={`var(--color-${activeChart})`} strokeWidth={2} dot={false} />
            </LineChart>
        </ChartContainer>
    </CardContent>
</Card>
