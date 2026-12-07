<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { PolarAngleAxis, PolarGrid, Radar, RadarChart } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    const chartData = [
        { month: 'January', desktop: 186, mobile: 160 },
        { month: 'February', desktop: 185, mobile: 170 },
        { month: 'March', desktop: 207, mobile: 180 },
        { month: 'April', desktop: 173, mobile: 160 },
        { month: 'May', desktop: 160, mobile: 190 },
        { month: 'June', desktop: 174, mobile: 204 },
    ];

    const chartConfig = {
        desktop: { label: 'Desktop', color: 'var(--chart-1)' },
        mobile: { label: 'Mobile', color: 'var(--chart-2)' },
    } satisfies ChartConfig;
</script>

<Card>
    <CardHeader class="items-center pb-4">
        <CardTitle>Radar Chart - Lines Only</CardTitle>
        <CardDescription>Showing total visitors for the last 6 months</CardDescription>
    </CardHeader>
    <CardContent class="pb-0">
        <ChartContainer config={chartConfig} class="mx-auto aspect-square max-h-[250px]">
            <RadarChart data={chartData}>
                <ChartTooltip cursor={false}>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} indicator="line" />
                    {/snippet}
                </ChartTooltip>
                <PolarAngleAxis dataKey="month" />
                <PolarGrid radialLines={false} />
                <Radar dataKey="desktop" fill="var(--color-desktop)" fillOpacity={0} stroke="var(--color-desktop)" strokeWidth={2} />
                <Radar dataKey="mobile" fill="var(--color-mobile)" fillOpacity={0} stroke="var(--color-mobile)" strokeWidth={2} />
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
