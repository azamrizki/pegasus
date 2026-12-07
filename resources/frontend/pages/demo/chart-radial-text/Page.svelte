<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { Label, PolarGrid, PolarRadiusAxis, RadialBar, RadialBarChart } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer } from '@/frontend/components/ui/chart';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    const chartData = [{ browser: 'safari', visitors: 200, fill: 'var(--color-safari)' }];

    const chartConfig = {
        visitors: { label: 'Visitors' },
        safari: { label: 'Safari', color: 'var(--chart-2)' },
    } satisfies ChartConfig;
</script>

<Card class="flex flex-col">
    <CardHeader class="items-center pb-0">
        <CardTitle>Radial Chart - Text</CardTitle>
        <CardDescription>January - June 2024</CardDescription>
    </CardHeader>
    <CardContent class="flex-1 pb-0">
        <ChartContainer config={chartConfig} class="mx-auto aspect-square max-h-[250px]">
            <RadialBarChart data={chartData} startAngle={0} endAngle={250} outerRadius={90} innerRadius={80}>
                <PolarGrid gridType="circle" radialLines={false} stroke="none" class="first:fill-muted last:fill-background" polarRadius={[90, 80]} />
                <RadialBar dataKey="visitors" background cornerRadius={10} />
                <PolarRadiusAxis tick={false} tickLine={false} axisLine={false}>
                    <Label>
                        {#snippet content({ viewBox })}
                            {#if viewBox && 'cx' in viewBox && 'cy' in viewBox}
                                <text x={viewBox.cx} y={viewBox.cy} text-anchor="middle" dominant-baseline="middle">
                                    <tspan x={viewBox.cx} y={viewBox.cy} class="fill-foreground text-4xl font-bold">{chartData[0].visitors.toLocaleString()}</tspan><tspan x={viewBox.cx} y={(viewBox.cy || 0) + 24} class="fill-muted-foreground">Visitors</tspan>
                                </text>
                            {/if}
                        {/snippet}
                    </Label>
                </PolarRadiusAxis>
            </RadialBarChart>
        </ChartContainer>
    </CardContent>
    <CardFooter class="flex-col gap-2 text-sm">
        <div class="flex items-center gap-2 leading-none font-medium">
            Trending up by 5.2% this month <Icon name="trending-up" class="h-4 w-4" />
        </div>
        <div class="leading-none text-muted-foreground">Showing total visitors for the last 6 months</div>
    </CardFooter>
</Card>
