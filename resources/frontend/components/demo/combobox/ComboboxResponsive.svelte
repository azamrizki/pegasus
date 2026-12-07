<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/frontend/components/ui/command';
    import { Drawer, DrawerContent, DrawerTrigger } from '@/frontend/components/ui/drawer';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import { useMediaQuery } from '@/frontend/composables/useMediaQuery.svelte';

    /**
     * define types
     */
    interface Status {
        value: string;
        label: string;
    }

    /**
     * define initialization
     */
    const isDesktop = useMediaQuery('(min-width: 768px)');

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

{#snippet triggerButton(props: Record<string, unknown>)}
    <Button variant="outline" {...props} class="w-[150px] justify-start">
        {selectedStatus ? selectedStatus.label : '+ Set status'}
    </Button>
{/snippet}

{#snippet statusList()}
    <Command>
        <CommandInput placeholder="Filter status..." />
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
{/snippet}

{#if isDesktop.matches}
    <Popover bind:open>
        <PopoverTrigger>
            {#snippet child({ props })}
                {@render triggerButton(props)}
            {/snippet}
        </PopoverTrigger>
        <PopoverContent class="w-[200px] p-0" align="start">
            {@render statusList()}
        </PopoverContent>
    </Popover>
{:else}
    <Drawer bind:open>
        <DrawerTrigger>
            {#snippet child({ props })}
                {@render triggerButton(props)}
            {/snippet}
        </DrawerTrigger>
        <DrawerContent>
            <div class="mt-4 border-t">
                {@render statusList()}
            </div>
        </DrawerContent>
    </Drawer>
{/if}
