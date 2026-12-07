<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';

    import { Bar, BarChart, XAxis } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';

    /**
     * define variable
     */
    const chartData = [
        { date: '2024-07-15', running: 450, swimming: 300 },
        { date: '2024-07-16', running: 380, swimming: 420 },
        { date: '2024-07-17', running: 520, swimming: 120 },
        { date: '2024-07-18', running: 140, swimming: 550 },
        { date: '2024-07-19', running: 600, swimming: 350 },
        { date: '2024-07-20', running: 480, swimming: 400 },
    ];

    const chartConfig = {
        running: { label: 'Running', color: 'var(--chart-1)' },
        swimming: { label: 'Swimming', color: 'var(--chart-2)' },
    } satisfies ChartConfig;
</script>

<Card>
    <CardHeader>
        <CardTitle>Tooltip - Advanced</CardTitle>
        <CardDescription>Tooltip with custom formatter and total.</CardDescription>
    </CardHeader>
    <CardContent>
        <ChartContainer config={chartConfig}>
            <BarChart accessibilityLayer data={chartData}>
                <XAxis
                    dataKey="date"
                    tickLine={false}
                    tickMargin={10}
                    axisLine={false}
                    tickFormatter={(value) => new Date(value).toLocaleDateString('en-US', { weekday: 'short' })}
                />
                <Bar dataKey="running" stackId="a" fill="var(--color-running)" radius={[0, 0, 4, 4]} />
                <Bar dataKey="swimming" stackId="a" fill="var(--color-swimming)" radius={[4, 4, 0, 0]} />
                <ChartTooltip cursor={false} defaultIndex={1}>
                    {#snippet content(props)}
                        <ChartTooltipContent {...props} hideLabel class="w-[180px]">
                            {#snippet formatter({ value, name, item, index })}
                                <div class="h-2.5 w-2.5 shrink-0 rounded-[2px] bg-(--color-bg)" style:--color-bg={`var(--color-${name})`}></div>
                                {chartConfig[name as keyof typeof chartConfig]?.label || name}
                                <div class="ml-auto flex items-baseline gap-0.5 font-mono font-medium text-foreground tabular-nums">
                                    {value}
                                    <span class="font-normal text-muted-foreground">kcal</span>
                                </div>
                                {#if index === 1}
                                    <div class="mt-1.5 flex basis-full items-center border-t pt-1.5 text-xs font-medium text-foreground">
                                        Total
                                        <div class="ml-auto flex items-baseline gap-0.5 font-mono font-medium text-foreground tabular-nums">
                                            {item.payload.running + item.payload.swimming}
                                            <span class="font-normal text-muted-foreground">kcal</span>
                                        </div>
                                    </div>
                                {/if}
                            {/snippet}
                        </ChartTooltipContent>
                    {/snippet}
                </ChartTooltip>
            </BarChart>
        </ChartContainer>
    </CardContent>
</Card>
