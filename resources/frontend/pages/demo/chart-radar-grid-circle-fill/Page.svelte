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
        { month: 'January', desktop: 186 },
        { month: 'February', desktop: 285 },
        { month: 'March', desktop: 237 },
        { month: 'April', desktop: 203 },
        { month: 'May', desktop: 209 },
        { month: 'June', desktop: 264 },
    ];

    const chartConfig = {
        desktop: { label: 'Desktop', color: 'var(--chart-1)' },
    } satisfies ChartConfig;
</script>

<Card>
    <CardHeader class="items-center pb-4">
        <CardTitle>Radar Chart - Grid Circle Filled</CardTitle>
        <CardDescription>Showing total visitors for the last 6 months</CardDescription>
    </CardHeader>
    <CardContent class="pb-0">
        <ChartContainer config={chartConfig} class="mx-auto aspect-square max-h-[250px]">
            <RadarChart data={chartData}>
                <ChartTooltip cursor={false}>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} />
                    {/snippet}
                </ChartTooltip>
                <PolarGrid class="fill-(--color-desktop) opacity-20" gridType="circle" />
                <PolarAngleAxis dataKey="month" />
                <Radar dataKey="desktop" fill="var(--color-desktop)" fillOpacity={0.5} />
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
