<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { addDays, Calendar, DateLib } from '@/frontend/components/ui/calendar';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';

    /**
     * define variable
     */
    let date = $state<Date | undefined>();
    const lib = new DateLib();
</script>

<Popover>
    <PopoverTrigger>
        {#snippet child({ props })}
            <Button variant="outline" class={['w-[240px] justify-start text-left font-normal', !date && 'text-muted-foreground']} {...props}>
                <Icon name="calendar" />
                {#if date}
                    {lib.format(date, 'PPP')}
                {:else}
                    <span>Pick a date</span>
                {/if}
            </Button>
        {/snippet}
    </PopoverTrigger>
    <PopoverContent align="start" class="flex w-auto flex-col space-y-2 p-2">
        <Select onValueChange={(value) => (date = addDays(new Date(), parseInt(value)))}>
            <SelectTrigger>
                <SelectValue placeholder="Select" />
            </SelectTrigger>
            <SelectContent position="popper">
                <SelectItem value="0">Today</SelectItem>
                <SelectItem value="1">Tomorrow</SelectItem>
                <SelectItem value="3">In 3 days</SelectItem>
                <SelectItem value="7">In a week</SelectItem>
            </SelectContent>
        </Select>
        <div class="rounded-md border">
            <Calendar mode="single" bind:selected={date} />
        </div>
    </PopoverContent>
</Popover>
