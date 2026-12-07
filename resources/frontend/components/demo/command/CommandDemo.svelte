<script lang="ts">
    /**
     * define import
     */
    import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList, CommandSeparator, CommandShortcut } from '@/frontend/components/ui/command';
    import { Icon } from '@/frontend/components/ui/icon';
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
</Command>
