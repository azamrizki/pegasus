<script lang="ts">
    /**
     * define import
     */
    import type { PieSectorShapeProps } from '@/frontend/components/core/chart';
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { Pie, PieChart, Sector } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    const chartData = [
        { browser: 'chrome', visitors: 275, fill: 'var(--color-chrome)' },
        { browser: 'safari', visitors: 200, fill: 'var(--color-safari)' },
        { browser: 'firefox', visitors: 187, fill: 'var(--color-firefox)' },
        { browser: 'edge', visitors: 173, fill: 'var(--color-edge)' },
        { browser: 'other', visitors: 90, fill: 'var(--color-other)' },
    ];

    const chartConfig = {
        visitors: { label: 'Visitors' },
        chrome: { label: 'Chrome', color: 'var(--chart-1)' },
        safari: { label: 'Safari', color: 'var(--chart-2)' },
        firefox: { label: 'Firefox', color: 'var(--chart-3)' },
        edge: { label: 'Edge', color: 'var(--chart-4)' },
        other: { label: 'Other', color: 'var(--chart-5)' },
    } satisfies ChartConfig;

    const ACTIVE_INDEX = 0;
</script>

<Card class="flex flex-col">
    <CardHeader class="items-center pb-0">
        <CardTitle>Pie Chart - Donut Active</CardTitle>
        <CardDescription>January - June 2024</CardDescription>
    </CardHeader>
    <CardContent class="flex-1 pb-0">
        <ChartContainer config={chartConfig} class="mx-auto aspect-square max-h-[250px]">
            <PieChart>
                <ChartTooltip cursor={false}>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} hideLabel />
                    {/snippet}
                </ChartTooltip>
                <Pie data={chartData} dataKey="visitors" nameKey="browser" innerRadius={60} strokeWidth={5}>
                    {#snippet shape({ index, outerRadius = 0, ...props }: PieSectorShapeProps)}
                        <Sector {...props} outerRadius={index === ACTIVE_INDEX ? outerRadius + 10 : outerRadius} />
                    {/snippet}
                </Pie>
            </PieChart>
        </ChartContainer>
    </CardContent>
    <CardFooter class="flex-col gap-2 text-sm">
        <div class="flex items-center gap-2 leading-none font-medium">
            Trending up by 5.2% this month <Icon name="trending-up" class="h-4 w-4" />
        </div>
        <div class="leading-none text-muted-foreground">Showing total visitors for the last 6 months</div>
    </CardFooter>
</Card>
