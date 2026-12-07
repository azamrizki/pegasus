<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';
    import type { DateRange } from '@/frontend/components/ui/calendar';

    import { Button } from '@/frontend/components/ui/button';
    import { addDays, Calendar, DateLib } from '@/frontend/components/ui/calendar';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';

    /**
     * define props
     */
    let { class: className }: HTMLAttributes<HTMLDivElement> = $props();

    /**
     * define variable
     */
    let date = $state<DateRange | undefined>({ from: new Date(2022, 0, 20), to: addDays(new Date(2022, 0, 20), 20) });
    const lib = new DateLib();
</script>

<div class={['grid gap-2', className]}>
    <Popover>
        <PopoverTrigger>
            {#snippet child({ props })}
                <Button id="date" variant="outline" class={['w-[300px] justify-start text-left font-normal', !date && 'text-muted-foreground']} {...props}>
                    <Icon name="calendar" />
                    {#if date?.from}
                        {#if date.to}
                            {lib.format(date.from, 'LLL dd, y')} - {lib.format(date.to, 'LLL dd, y')}
                        {:else}
                            {lib.format(date.from, 'LLL dd, y')}
                        {/if}
                    {:else}
                        <span>Pick a date</span>
                    {/if}
                </Button>
            {/snippet}
        </PopoverTrigger>
        <PopoverContent class="w-auto p-0" align="start">
            <Calendar initialFocus mode="range" defaultMonth={date?.from} bind:selected={date} numberOfMonths={2} />
        </PopoverContent>
    </Popover>
</div>
