<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/frontend/components/ui/command';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';

    /**
     * define types
     */
    interface Status {
        value: string;
        label: string;
    }

    /**
     * define variable
     */
    const statuses: Status[] = [
        { value: 'backlog', label: 'Backlog' },
        { value: 'todo', label: 'Todo' },
        { value: 'in progress', label: 'In Progress' },
        { value: 'done', label: 'Done' },
        { value: 'canceled', label: 'Canceled' },
    ];

    let open = $state(false);
    let selectedStatus = $state<Status | null>(null);
</script>

<div class="flex items-center space-x-4">
    <p class="text-sm text-muted-foreground">Status</p>
    <Popover bind:open>
        <PopoverTrigger>
            {#snippet child({ props })}
                <Button variant="outline" {...props} class="w-[150px] justify-start">
                    {selectedStatus ? selectedStatus.label : '+ Set status'}
                </Button>
            {/snippet}
        </PopoverTrigger>
        <PopoverContent class="p-0" side="right" align="start">
            <Command>
                <CommandInput placeholder="Change status..." />
                <CommandList>
                    <CommandEmpty>No results found.</CommandEmpty>
                    <CommandGroup>
                        {#each statuses as status (status.value)}
                            <CommandItem
                                value={status.value}
                                onSelect={(value) => {
                                    selectedStatus = statuses.find((priority) => priority.value === value) || null;
                                    open = false;
                                }}
                            >
                                {status.label}
                            </CommandItem>
                        {/each}
                    </CommandGroup>
                </CommandList>
            </Command>
        </PopoverContent>
    </Popover>
</div>
