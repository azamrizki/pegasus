<script lang="ts">
    /**
     * define import
     */
    import { useShortcut } from '@/frontend/composables/useShortcut';

    import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList, CommandSeparator, CommandShortcut } from '@/frontend/components/ui/command';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define initialization
     */
    const shortcut = useShortcut();
</script>

<Command class="rounded-lg border shadow-md md:min-w-[450px]">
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
            <CommandItem disabled>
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
</Command>
