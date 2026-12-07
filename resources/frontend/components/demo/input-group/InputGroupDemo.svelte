<script lang="ts">
    /**
     * define import
     */
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput, InputGroupText, InputGroupTextarea } from '@/frontend/components/ui/input-group';
    import { Separator } from '@/frontend/components/ui/separator';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';
</script>

<div class="grid w-full max-w-sm gap-6">
    <InputGroup>
        <InputGroupInput placeholder="Search..." />
        <InputGroupAddon>
            <Icon name="search" />
        </InputGroupAddon>
        <InputGroupAddon align="inline-end">12 results</InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupInput placeholder="example.com" class="pl-1!" />
        <InputGroupAddon>
            <InputGroupText>https://</InputGroupText>
        </InputGroupAddon>
        <InputGroupAddon align="inline-end">
            <Tooltip>
                <TooltipTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton class="rounded-full" size="icon-xs" {...props}>
                            <Icon name="tabler:info-circle" />
                        </InputGroupButton>
                    {/snippet}
                </TooltipTrigger>
                <TooltipContent>This is content in a tooltip.</TooltipContent>
            </Tooltip>
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupTextarea placeholder="Ask, Search or Chat..." />
        <InputGroupAddon align="block-end">
            <InputGroupButton variant="outline" class="rounded-full" size="icon-xs">
                <Icon name="tabler:plus" />
            </InputGroupButton>
            <DropdownMenu>
                <DropdownMenuTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton variant="ghost" {...props}>Auto</InputGroupButton>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent side="top" align="start" class="[--radius:0.95rem]">
                    <DropdownMenuItem>Auto</DropdownMenuItem>
                    <DropdownMenuItem>Agent</DropdownMenuItem>
                    <DropdownMenuItem>Manual</DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            <InputGroupText class="ml-auto">52% used</InputGroupText>
            <Separator orientation="vertical" class="h-4!" />
            <InputGroupButton variant="default" class="rounded-full" size="icon-xs" disabled>
                <Icon name="arrow-up" />
                <span class="sr-only">Send</span>
            </InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupInput placeholder="@shadcn" />
        <InputGroupAddon align="inline-end">
            <div class="flex size-4 items-center justify-center rounded-full bg-primary text-primary-foreground">
                <Icon name="tabler:check" class="size-3" />
            </div>
        </InputGroupAddon>
    </InputGroup>
</div>
