<script lang="ts">
    /**
     * define import
     */
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/ui/input-group';
</script>

<div class="grid w-full max-w-sm gap-4">
    <InputGroup>
        <InputGroupInput placeholder="Enter file name" />
        <InputGroupAddon align="inline-end">
            <DropdownMenu>
                <DropdownMenuTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton variant="ghost" aria-label="More" size="icon-xs" {...props}>
                            <Icon name="ellipsis" />
                        </InputGroupButton>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem>Settings</DropdownMenuItem>
                    <DropdownMenuItem>Copy path</DropdownMenuItem>
                    <DropdownMenuItem>Open location</DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </InputGroupAddon>
    </InputGroup>
    <InputGroup class="[--radius:1rem]">
        <InputGroupInput placeholder="Enter search query" />
        <InputGroupAddon align="inline-end">
            <DropdownMenu>
                <DropdownMenuTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton variant="ghost" class="pr-1.5! text-xs" {...props}>
                            Search In... <Icon name="chevron-down" class="size-3" />
                        </InputGroupButton>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="[--radius:0.95rem]">
                    <DropdownMenuItem>Documentation</DropdownMenuItem>
                    <DropdownMenuItem>Blog Posts</DropdownMenuItem>
                    <DropdownMenuItem>Changelog</DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </InputGroupAddon>
    </InputGroup>
</div>
