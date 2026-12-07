<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { Pie, PieChart } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    const desktopData = [
        { month: 'january', desktop: 186, fill: 'var(--color-january)' },
        { month: 'february', desktop: 305, fill: 'var(--color-february)' },
        { month: 'march', desktop: 237, fill: 'var(--color-march)' },
        { month: 'april', desktop: 173, fill: 'var(--color-april)' },
        { month: 'may', desktop: 209, fill: 'var(--color-may)' },
    ];

    const mobileData = [
        { month: 'january', mobile: 80, fill: 'var(--color-january)' },
        { month: 'february', mobile: 200, fill: 'var(--color-february)' },
        { month: 'march', mobile: 120, fill: 'var(--color-march)' },
        { month: 'april', mobile: 190, fill: 'var(--color-april)' },
        { month: 'may', mobile: 130, fill: 'var(--color-may)' },
    ];

    const chartConfig = {
        visitors: { label: 'Visitors' },
        desktop: { label: 'Desktop' },
        mobile: { label: 'Mobile' },
        january: { label: 'January', color: 'var(--chart-1)' },
        february: { label: 'February', color: 'var(--chart-2)' },
        march: { label: 'March', color: 'var(--chart-3)' },
        april: { label: 'April', color: 'var(--chart-4)' },
        may: { label: 'May', color: 'var(--chart-5)' },
    } satisfies ChartConfig;

    /**
     * the hovered ring's series label (Desktop / Mobile)
     */
    function labelFormatter(_: unknown, payload: { dataKey?: unknown }[]) {
        return chartConfig[payload?.[0].dataKey as keyof typeof chartConfig].label;
    }
</script>

<Card class="flex flex-col">
    <CardHeader class="items-center pb-0">
        <CardTitle>Pie Chart - Stacked</CardTitle>
        <CardDescription>January - June 2024</CardDescription>
    </CardHeader>
    <CardContent class="flex-1 pb-0">
        <ChartContainer config={chartConfig} class="mx-auto aspect-square max-h-[250px]">
            <PieChart>
                <ChartTooltip>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} labelKey="visitors" nameKey="month" indicator="line" {labelFormatter} />
                    {/snippet}
                </ChartTooltip>
                <Pie data={desktopData} dataKey="desktop" outerRadius={60} />
                <Pie data={mobileData} dataKey="mobile" innerRadius={70} outerRadius={90} />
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
