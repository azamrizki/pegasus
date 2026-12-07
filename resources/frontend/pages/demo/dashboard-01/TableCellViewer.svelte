<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';
    import type { Item } from './data';

    import { useIsMobile } from '@/frontend/composables/useIsMobile.svelte';
    import { Area, AreaChart, CartesianGrid, XAxis } from '@/frontend/components/core/chart';
    import { Button } from '@/frontend/components/ui/button';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Drawer, DrawerClose, DrawerContent, DrawerDescription, DrawerFooter, DrawerHeader, DrawerTitle, DrawerTrigger } from '@/frontend/components/ui/drawer';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';
    import { Separator } from '@/frontend/components/ui/separator';

    /**
     * define types
     */
    interface Props {
        item: Item;
    }

    /**
     * define props
     */
    let { item }: Props = $props();

    /**
     * define initialization
     */
    const mobile = useIsMobile();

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
        desktop: { label: 'Desktop', color: 'var(--primary)' },
        mobile: { label: 'Mobile', color: 'var(--primary)' },
    } satisfies ChartConfig;
</script>

<Drawer direction={mobile.matches ? 'bottom' : 'right'}>
    <DrawerTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="link" class="w-fit px-0 text-left text-foreground">
                {item.header}
            </Button>
        {/snippet}
    </DrawerTrigger>
    <DrawerContent>
        <!-- shadcn's cn() keeps DrawerHeader's md:gap-1.5 next to gap-1, so the md gap stays 1.5 -->
        <DrawerHeader class="gap-1 md:gap-1.5">
            <DrawerTitle>{item.header}</DrawerTitle>
            <DrawerDescription>Showing total visitors for the last 6 months</DrawerDescription>
        </DrawerHeader>
        <div class="flex flex-col gap-4 overflow-y-auto px-4 text-sm">
            {#if !mobile.matches}
                <ChartContainer config={chartConfig}>
                    <AreaChart accessibilityLayer data={chartData} margin={{ left: 0, right: 10 }}>
                        <CartesianGrid vertical={false} />
                        <XAxis dataKey="month" tickLine={false} axisLine={false} tickMargin={8} tickFormatter={(value: string) => value.slice(0, 3)} hide />
                        <ChartTooltip cursor={false}>
                            {#snippet content(props)}
                                <ChartTooltipContent {...props} indicator="dot" />
                            {/snippet}
                        </ChartTooltip>
                        <Area dataKey="mobile" type="natural" fill="var(--color-mobile)" fillOpacity={0.6} stroke="var(--color-mobile)" stackId="a" />
                        <Area dataKey="desktop" type="natural" fill="var(--color-desktop)" fillOpacity={0.4} stroke="var(--color-desktop)" stackId="a" />
                    </AreaChart>
                </ChartContainer>
                <Separator />
                <div class="grid gap-2">
                    <div class="flex gap-2 leading-none font-medium">
                        Trending up by 5.2% this month <Icon name="tabler:trending-up" class="size-4" />
                    </div>
                    <div class="text-muted-foreground">
                        Showing total visitors for the last 6 months. This is just some random text to test the layout. It spans multiple lines and should
                        wrap around.
                    </div>
                </div>
                <Separator />
            {/if}
            <form class="flex flex-col gap-4">
                <div class="flex flex-col gap-3">
                    <Label for="header">Header</Label>
                    <Input id="header" value={item.header} />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="flex flex-col gap-3">
                        <Label for="type">Type</Label>
                        <Select defaultValue={item.type}>
                            <SelectTrigger id="type" class="w-full">
                                <SelectValue placeholder="Select a type" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="Table of Contents">Table of Contents</SelectItem>
                                <SelectItem value="Executive Summary">Executive Summary</SelectItem>
                                <SelectItem value="Technical Approach">Technical Approach</SelectItem>
                                <SelectItem value="Design">Design</SelectItem>
                                <SelectItem value="Capabilities">Capabilities</SelectItem>
                                <SelectItem value="Focus Documents">Focus Documents</SelectItem>
                                <SelectItem value="Narrative">Narrative</SelectItem>
                                <SelectItem value="Cover Page">Cover Page</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="flex flex-col gap-3">
                        <Label for="status">Status</Label>
                        <Select defaultValue={item.status}>
                            <SelectTrigger id="status" class="w-full">
                                <SelectValue placeholder="Select a status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="Done">Done</SelectItem>
                                <SelectItem value="In Progress">In Progress</SelectItem>
                                <SelectItem value="Not Started">Not Started</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="flex flex-col gap-3">
                        <Label for="target">Target</Label>
                        <Input id="target" value={item.target} />
                    </div>
                    <div class="flex flex-col gap-3">
                        <Label for="limit">Limit</Label>
                        <Input id="limit" value={item.limit} />
                    </div>
                </div>
                <div class="flex flex-col gap-3">
                    <Label for="reviewer">Reviewer</Label>
                    <Select defaultValue={item.reviewer}>
                        <SelectTrigger id="reviewer" class="w-full">
                            <SelectValue placeholder="Select a reviewer" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="Eddie Lake">Eddie Lake</SelectItem>
                            <SelectItem value="Jamik Tashpulatov">Jamik Tashpulatov</SelectItem>
                            <SelectItem value="Emily Whalen">Emily Whalen</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </form>
        </div>
        <DrawerFooter>
            <Button>Submit</Button>
            <DrawerClose>
                {#snippet child({ props })}
                    <Button {...props} variant="outline">Done</Button>
                {/snippet}
            </DrawerClose>
        </DrawerFooter>
    </DrawerContent>
</Drawer>
