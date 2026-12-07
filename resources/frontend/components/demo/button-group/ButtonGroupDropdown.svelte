<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuGroup, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<ButtonGroup>
    <Button variant="outline">Follow</Button>
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button variant="outline" class="pl-2!" {...props}>
                    <Icon name="chevron-down" />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="[--radius:1rem]">
            <DropdownMenuGroup>
                <DropdownMenuItem>
                    <Icon name="volume-off" />
                    Mute Conversation
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <Icon name="check" />
                    Mark as Read
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <Icon name="triangle-exclamation-point" />
                    Report Conversation
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <Icon name="user-round-x" />
                    Block User
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <Icon name="share" />
                    Share Conversation
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <Icon name="copy" />
                    Copy Conversation
                </DropdownMenuItem>
            </DropdownMenuGroup>
            <DropdownMenuSeparator />
            <DropdownMenuGroup>
                <DropdownMenuItem variant="destructive">
                    <Icon name="trash" />
                    Delete Conversation
                </DropdownMenuItem>
            </DropdownMenuGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</ButtonGroup>
