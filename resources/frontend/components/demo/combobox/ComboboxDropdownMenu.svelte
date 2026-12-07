<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/frontend/components/ui/command';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuGroup,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
        DropdownMenuShortcut,
        DropdownMenuSub,
        DropdownMenuSubContent,
        DropdownMenuSubTrigger,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    const labels = ['feature', 'bug', 'enhancement', 'documentation', 'design', 'question', 'maintenance'];

    let label = $state('feature');
    let open = $state(false);
</script>

<div class="flex w-full flex-col items-start justify-between rounded-md border px-4 py-3 sm:flex-row sm:items-center">
    <p class="text-sm leading-none font-medium">
        <span class="mr-2 rounded-lg bg-primary px-2 py-1 text-xs text-primary-foreground">{label}</span><span class="text-muted-foreground">Create a new project</span>
    </p>
    <DropdownMenu bind:open>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button variant="ghost" size="sm" {...props}>
                    <Icon name="ellipsis" />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-[200px]">
            <DropdownMenuLabel>Actions</DropdownMenuLabel>
            <DropdownMenuGroup>
                <DropdownMenuItem>Assign to...</DropdownMenuItem>
                <DropdownMenuItem>Set due date...</DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuSub>
                    <DropdownMenuSubTrigger>Apply label</DropdownMenuSubTrigger>
                    <DropdownMenuSubContent class="p-0">
                        <Command>
                            <!-- svelte-ignore a11y_autofocus -->
                            <CommandInput placeholder="Filter label..." autofocus class="h-9" />
                            <CommandList>
                                <CommandEmpty>No label found.</CommandEmpty>
                                <CommandGroup>
                                    {#each labels as item (item)}
                                        <CommandItem
                                            value={item}
                                            onSelect={(value) => {
                                                label = value;
                                                open = false;
                                            }}
                                        >
                                            {item}
                                        </CommandItem>
                                    {/each}
                                </CommandGroup>
                            </CommandList>
                        </Command>
                    </DropdownMenuSubContent>
                </DropdownMenuSub>
                <DropdownMenuSeparator />
                <DropdownMenuItem class="text-red-600">
                    Delete
                    <DropdownMenuShortcut>⌘⌫</DropdownMenuShortcut>
                </DropdownMenuItem>
            </DropdownMenuGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</div>
