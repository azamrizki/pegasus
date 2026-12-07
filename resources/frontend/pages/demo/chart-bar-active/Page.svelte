<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { Bar, BarChart, CartesianGrid, Rectangle, XAxis } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    const chartData = [
        { browser: 'chrome', visitors: 187, fill: 'var(--color-chrome)' },
        { browser: 'safari', visitors: 200, fill: 'var(--color-safari)' },
        { browser: 'firefox', visitors: 275, fill: 'var(--color-firefox)' },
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

    const ACTIVE_INDEX = 2;
</script>

<Card>
    <CardHeader>
        <CardTitle>Bar Chart - Active</CardTitle>
        <CardDescription>January - June 2024</CardDescription>
    </CardHeader>
    <CardContent>
        <ChartContainer config={chartConfig}>
            <BarChart accessibilityLayer data={chartData}>
                <CartesianGrid vertical={false} />
                <XAxis
                    dataKey="browser"
                    tickLine={false}
                    tickMargin={10}
                    axisLine={false}
                    tickFormatter={(value) => chartConfig[value as keyof typeof chartConfig]?.label}
                />
                <ChartTooltip cursor={false}>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} hideLabel />
                    {/snippet}
                </ChartTooltip>
                <Bar dataKey="visitors" strokeWidth={2} radius={8}>
                    {#snippet shape({ index, x, y, width, height, radius, fill, payload, ...props })}
                        {#if index === ACTIVE_INDEX}
                            <Rectangle
                                {x}
                                {y}
                                {width}
                                {height}
                                {radius}
                                fill={fill as string}
                                stroke-width={props['stroke-width'] as number}
                                name={props.name as string}
                                fill-opacity={0.8}
                                stroke={payload.fill}
                                stroke-dasharray={4}
                                stroke-dashoffset={4}
                            />
                        {:else}
                            <Rectangle {x} {y} {width} {height} {radius} fill={fill as string} stroke-width={props['stroke-width'] as number} name={props.name as string} />
                        {/if}
                    {/snippet}
                </Bar>
            </BarChart>
        </ChartContainer>
    </CardContent>
    <CardFooter class="flex-col items-start gap-2 text-sm">
        <div class="flex gap-2 leading-none font-medium">
            Trending up by 5.2% this month <Icon name="trending-up" class="h-4 w-4" />
        </div>
        <div class="leading-none text-muted-foreground">Showing total visitors for the last 6 months</div>
    </CardFooter>
</Card>
