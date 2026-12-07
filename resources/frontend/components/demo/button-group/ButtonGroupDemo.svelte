<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuGroup,
        DropdownMenuItem,
        DropdownMenuRadioGroup,
        DropdownMenuRadioItem,
        DropdownMenuSeparator,
        DropdownMenuSub,
        DropdownMenuSubContent,
        DropdownMenuSubTrigger,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    let label = $state('personal');
</script>

<ButtonGroup>
    <ButtonGroup class="hidden sm:flex">
        <Button variant="outline" size="icon" aria-label="Go Back">
            <Icon name="arrow-left" />
        </Button>
    </ButtonGroup>
    <ButtonGroup>
        <Button variant="outline">Archive</Button>
        <Button variant="outline">Report</Button>
    </ButtonGroup>
    <ButtonGroup>
        <Button variant="outline">Snooze</Button>
        <DropdownMenu>
            <DropdownMenuTrigger>
                {#snippet child({ props })}
                    <Button variant="outline" size="icon" aria-label="More Options" {...props}>
                        <Icon name="ellipsis" />
                    </Button>
                {/snippet}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" class="w-52">
                <DropdownMenuGroup>
                    <DropdownMenuItem>
                        <Icon name="mail-check" />
                        Mark as Read
                    </DropdownMenuItem>
                    <DropdownMenuItem>
                        <Icon name="archive" />
                        Archive
                    </DropdownMenuItem>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                    <DropdownMenuItem>
                        <Icon name="clock" />
                        Snooze
                    </DropdownMenuItem>
                    <DropdownMenuItem>
                        <Icon name="calendar-plus" />
                        Add to Calendar
                    </DropdownMenuItem>
                    <DropdownMenuItem>
                        <Icon name="list-filter" />
                        Add to List
                    </DropdownMenuItem>
                    <DropdownMenuSub>
                        <DropdownMenuSubTrigger>
                            <Icon name="tag" />
                            Label As...
                        </DropdownMenuSubTrigger>
                        <DropdownMenuSubContent>
                            <DropdownMenuRadioGroup bind:value={label}>
                                <DropdownMenuRadioItem value="personal">Personal</DropdownMenuRadioItem>
                                <DropdownMenuRadioItem value="work">Work</DropdownMenuRadioItem>
                                <DropdownMenuRadioItem value="other">Other</DropdownMenuRadioItem>
                            </DropdownMenuRadioGroup>
                        </DropdownMenuSubContent>
                    </DropdownMenuSub>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                    <DropdownMenuItem variant="destructive">
                        <Icon name="trash-2" />
                        Trash
                    </DropdownMenuItem>
                </DropdownMenuGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    </ButtonGroup>
</ButtonGroup>
