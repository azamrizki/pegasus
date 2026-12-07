<script lang="ts">
    /**
     * define import
     */
    import { CommandDialog, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList, CommandSeparator, CommandShortcut } from '@/frontend/components/ui/command';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    let open = $state(false);

    /**
     * ⌘J / Ctrl+J toggles the palette
     */
    function handleKeydown(event: KeyboardEvent) {
        if (event.key === 'j' && (event.metaKey || event.ctrlKey)) {
            event.preventDefault();
            open = !open;
        }
    }
</script>

<svelte:window onkeydown={handleKeydown} />

<p class="text-sm text-muted-foreground">
    Press
    <kbd
        class="pointer-events-none inline-flex h-5 items-center gap-1 rounded border bg-muted px-1.5 font-mono text-[10px] font-medium text-muted-foreground opacity-100 select-none"
    >
        <span class="text-xs">⌘</span>J
    </kbd>
</p>
<CommandDialog bind:open>
    <CommandInput placeholder="Type a command or search..." />
    <CommandList>
        <CommandEmpty>No results found.</CommandEmpty>
        <CommandGroup heading="Suggestions">
            <CommandItem>
                <Icon name="calendar" />
                <span>Calendar</span>
            </CommandItem>
            <CommandItem>
                <Icon name="smile" />
                <span>Search Emoji</span>
            </CommandItem>
            <CommandItem>
                <Icon name="calculator" />
                <span>Calculator</span>
            </CommandItem>
        </CommandGroup>
        <CommandSeparator />
        <CommandGroup heading="Settings">
            <CommandItem>
                <Icon name="user" />
                <span>Profile</span><CommandShortcut>⌘P</CommandShortcut>
            </CommandItem>
            <CommandItem>
                <Icon name="credit-card" />
                <span>Billing</span><CommandShortcut>⌘B</CommandShortcut>
            </CommandItem>
            <CommandItem>
                <Icon name="settings" />
                <span>Settings</span><CommandShortcut>⌘S</CommandShortcut>
            </CommandItem>
        </CommandGroup>
    </CommandList>
</CommandDialog>
