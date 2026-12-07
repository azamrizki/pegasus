<script lang="ts">
    /**
     * define import
     */
    import type { PolarTickProps } from '@/frontend/components/core/chart';
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { PolarAngleAxis, PolarGrid, Radar, RadarChart } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    const chartData = [
        { month: 'January', desktop: 186, mobile: 80 },
        { month: 'February', desktop: 305, mobile: 200 },
        { month: 'March', desktop: 237, mobile: 120 },
        { month: 'April', desktop: 73, mobile: 190 },
        { month: 'May', desktop: 209, mobile: 130 },
        { month: 'June', desktop: 214, mobile: 140 },
    ];

    const chartConfig = {
        desktop: { label: 'Desktop', color: 'var(--chart-1)' },
        mobile: { label: 'Mobile', color: 'var(--chart-2)' },
    } satisfies ChartConfig;
</script>

<Card>
    <CardHeader class="items-center pb-4">
        <CardTitle>Radar Chart - Custom Label</CardTitle>
        <CardDescription>Showing total visitors for the last 6 months</CardDescription>
    </CardHeader>
    <CardContent class="pb-0">
        <ChartContainer config={chartConfig} class="mx-auto aspect-square max-h-[250px]">
            <RadarChart data={chartData} margin={{ top: 10, right: 10, bottom: 10, left: 10 }}>
                <ChartTooltip cursor={false}>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} indicator="line" />
                    {/snippet}
                </ChartTooltip>
                <PolarAngleAxis dataKey="month">
                    {#snippet tick({ x, y, textAnchor, index, ...props }: PolarTickProps)}
                        {@const data = chartData[index]}
                        <text {x} y={y + (index === 0 ? -10 : 0)} text-anchor={textAnchor} font-size={13} font-weight={500} {...props}><tspan>{data.desktop}</tspan><tspan class="fill-muted-foreground">/</tspan><tspan>{data.mobile}</tspan><tspan {x} dy="1rem" font-size={12} class="fill-muted-foreground">{data.month}</tspan></text>
                    {/snippet}
                </PolarAngleAxis>
                <PolarGrid />
                <Radar dataKey="desktop" fill="var(--color-desktop)" fillOpacity={0.6} />
                <Radar dataKey="mobile" fill="var(--color-mobile)" />
            </RadarChart>
        </ChartContainer>
    </CardContent>
    <CardFooter class="flex-col gap-2 text-sm">
        <div class="flex items-center gap-2 leading-none font-medium">
            Trending up by 5.2% this month <Icon name="trending-up" class="h-4 w-4" />
        </div>
        <div class="flex items-center gap-2 leading-none text-muted-foreground">January - June 2024</div>
    </CardFooter>
</Card>
