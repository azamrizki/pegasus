<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { PolarAngleAxis, PolarGrid, Radar, RadarChart } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartLegend, ChartLegendContent, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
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
        desktop: { label: 'Desktop', color: 'var(--chart-1)', icon: 'arrow-down-from-line' },
        mobile: { label: 'Mobile', color: 'var(--chart-2)', icon: 'arrow-up-from-line' },
    } satisfies ChartConfig;
</script>

<Card>
    <CardHeader class="items-center pb-4">
        <CardTitle>Radar Chart - Icons</CardTitle>
        <CardDescription>Showing total visitors for the last 6 months</CardDescription>
    </CardHeader>
    <CardContent>
        <ChartContainer config={chartConfig} class="mx-auto aspect-square max-h-[250px]">
            <RadarChart data={chartData} margin={{ top: -40, bottom: -10, left: 0, right: 0 }}>
                <ChartTooltip cursor={false}>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} indicator="line" />
                    {/snippet}
                </ChartTooltip>
                <PolarAngleAxis dataKey="month" />
                <PolarGrid />
                <Radar dataKey="desktop" fill="var(--color-desktop)" fillOpacity={0.6} />
                <Radar dataKey="mobile" fill="var(--color-mobile)" />
                <ChartLegend>
                    {#snippet content(props)}
                        <ChartLegendContent {...props} class="mt-8" />
                    {/snippet}
                </ChartLegend>
            </RadarChart>
        </ChartContainer>
    </CardContent>
    <CardFooter class="flex-col gap-2 pt-4 text-sm">
        <div class="flex items-center gap-2 leading-none font-medium">
            Trending up by 5.2% this month <Icon name="trending-up" class="h-4 w-4" />
        </div>
        <div class="flex items-center gap-2 leading-none text-muted-foreground">January - June 2024</div>
    </CardFooter>
</Card>
