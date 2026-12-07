<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Calendar, DateLib } from '@/frontend/components/ui/calendar';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';

    /**
     * define variable
     *
     * `lib.format` stands in for date-fns' format.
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
    <PopoverContent class="w-auto p-0" align="start">
        <Calendar mode="single" bind:selected={date} initialFocus />
    </PopoverContent>
</Popover>
