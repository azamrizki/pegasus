<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { CartesianGrid, LabelList, Line, LineChart } from '@/frontend/components/core/chart';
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
        visitors: { label: 'Visitors', color: 'var(--chart-2)' },
        chrome: { label: 'Chrome', color: 'var(--chart-1)' },
        safari: { label: 'Safari', color: 'var(--chart-2)' },
        firefox: { label: 'Firefox', color: 'var(--chart-3)' },
        edge: { label: 'Edge', color: 'var(--chart-4)' },
        other: { label: 'Other', color: 'var(--chart-5)' },
    } satisfies ChartConfig;
</script>

<Card>
    <CardHeader>
        <CardTitle>Line Chart - Custom Label</CardTitle>
        <CardDescription>January - June 2024</CardDescription>
    </CardHeader>
    <CardContent>
        <ChartContainer config={chartConfig}>
            <LineChart accessibilityLayer data={chartData} margin={{ top: 24, left: 24, right: 24 }}>
                <CartesianGrid vertical={false} />
                <ChartTooltip cursor={false}>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} indicator="line" nameKey="visitors" hideLabel />
                    {/snippet}
                </ChartTooltip>
                <Line dataKey="visitors" type="natural" stroke="var(--color-visitors)" strokeWidth={2} dot={{ fill: 'var(--color-visitors)' }} activeDot={{ r: 6 }}>
                    <LabelList position="top" offset={12} class="fill-foreground" fontSize={12} dataKey="browser" formatter={(value) => chartConfig[value as keyof typeof chartConfig]?.label} />
                </Line>
            </LineChart>
        </ChartContainer>
    </CardContent>
    <CardFooter class="flex-col items-start gap-2 text-sm">
        <div class="flex gap-2 leading-none font-medium">
            Trending up by 5.2% this month <Icon name="trending-up" class="h-4 w-4" />
        </div>
        <div class="leading-none text-muted-foreground">Showing total visitors for the last 6 months</div>
    </CardFooter>
</Card>
