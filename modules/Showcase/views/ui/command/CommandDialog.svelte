<script lang="ts">
    /**
     * define import
     */
    import { useShortcut } from '@/frontend/composables/useShortcut';

    import { CommandDialog, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList, CommandSeparator, CommandShortcut } from '@/frontend/components/ui/command';
    import { Icon } from '@/frontend/components/ui/icon';
    import { KbdShortcut } from '@/frontend/components/ui/kbd';

    /**
     * define initialization
     */
    const shortcut = useShortcut();

    /**
     * define variable
     */
    let open = $state(false);

    /**
     * `mod+j` (⌘J / Ctrl+J) toggles the palette
     */
    function handleKeydown(event: KeyboardEvent) {
        if (shortcut.match(event, 'mod+j')) {
            event.preventDefault();
            open = !open;
        }
    }
</script>

<svelte:window onkeydown={handleKeydown} />

<p class="text-sm text-muted-foreground">
    Press <KbdShortcut keys="mod+j" />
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
                <span>Profile</span><CommandShortcut>{shortcut.label('mod+p')}</CommandShortcut>
            </CommandItem>
            <CommandItem>
                <Icon name="credit-card" />
                <span>Billing</span><CommandShortcut>{shortcut.label('mod+b')}</CommandShortcut>
            </CommandItem>
            <CommandItem>
                <Icon name="settings" />
                <span>Settings</span><CommandShortcut>{shortcut.label('mod+s')}</CommandShortcut>
            </CommandItem>
        </CommandGroup>
    </CommandList>
</CommandDialog>
