<script lang="ts">
    /**
     * define import
     */
    import { Bar, BarChart, ResponsiveContainer } from '@/frontend/components/core/chart';
    import { Button } from '@/frontend/components/ui/button';
    import { Drawer, DrawerClose, DrawerContent, DrawerDescription, DrawerFooter, DrawerHeader, DrawerTitle, DrawerTrigger } from '@/frontend/components/ui/drawer';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    const data = [{ goal: 400 }, { goal: 300 }, { goal: 200 }, { goal: 300 }, { goal: 200 }, { goal: 278 }, { goal: 189 }, { goal: 239 }, { goal: 300 }, { goal: 200 }, { goal: 278 }, { goal: 189 }, { goal: 349 }];

    let goal = $state(350);

    /**
     * move the goal by `adjustment`, kept between 200 and 400
     */
    function onClick(adjustment: number) {
        goal = Math.max(200, Math.min(400, goal + adjustment));
    }
</script>

<Drawer>
    <DrawerTrigger>
        {#snippet child({ props })}
            <Button variant="outline" {...props}>Open Drawer</Button>
        {/snippet}
    </DrawerTrigger>
    <DrawerContent>
        <div class="mx-auto w-full max-w-sm">
            <DrawerHeader>
                <DrawerTitle>Move Goal</DrawerTitle>
                <DrawerDescription>Set your daily activity goal.</DrawerDescription>
            </DrawerHeader>
            <div class="p-4 pb-0">
                <div class="flex items-center justify-center space-x-2">
                    <Button variant="outline" size="icon" class="h-8 w-8 shrink-0 rounded-full" onclick={() => onClick(-10)} disabled={goal <= 200}>
                        <Icon name="minus" />
                        <span class="sr-only">Decrease</span>
                    </Button>
                    <div class="flex-1 text-center">
                        <div class="text-7xl font-bold tracking-tighter">
                            {goal}
                        </div>
                        <div class="text-[0.70rem] text-muted-foreground uppercase">Calories/day</div>
                    </div>
                    <Button variant="outline" size="icon" class="h-8 w-8 shrink-0 rounded-full" onclick={() => onClick(10)} disabled={goal >= 400}>
                        <Icon name="plus" />
                        <span class="sr-only">Increase</span>
                    </Button>
                </div>
                <div class="mt-3 h-[120px]">
                    <ResponsiveContainer width="100%" height="100%">
                        <BarChart {data}>
                            <Bar dataKey="goal" style="fill: hsl(var(--foreground)); opacity: 0.9;" />
                        </BarChart>
                    </ResponsiveContainer>
                </div>
            </div>
            <DrawerFooter>
                <Button>Submit</Button>
                <DrawerClose>
                    {#snippet child({ props })}
                        <Button variant="outline" {...props}>Cancel</Button>
                    {/snippet}
                </DrawerClose>
            </DrawerFooter>
        </div>
    </DrawerContent>
</Drawer>
