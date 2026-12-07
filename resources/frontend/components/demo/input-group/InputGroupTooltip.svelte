<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';
</script>

<div class="grid w-full max-w-sm gap-4">
    <InputGroup>
        <InputGroupInput placeholder="Enter password" type="password" />
        <InputGroupAddon align="inline-end">
            <Tooltip>
                <TooltipTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton variant="ghost" aria-label="Info" size="icon-xs" {...props}>
                            <Icon name="info" />
                        </InputGroupButton>
                    {/snippet}
                </TooltipTrigger>
                <TooltipContent>
                    <p>Password must be at least 8 characters</p>
                </TooltipContent>
            </Tooltip>
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupInput placeholder="Your email address" />
        <InputGroupAddon align="inline-end">
            <Tooltip>
                <TooltipTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton variant="ghost" aria-label="Help" size="icon-xs" {...props}>
                            <Icon name="circle-question-mark" />
                        </InputGroupButton>
                    {/snippet}
                </TooltipTrigger>
                <TooltipContent>
                    <p>We&apos;ll use this to send you notifications</p>
                </TooltipContent>
            </Tooltip>
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupInput placeholder="Enter API key" />
        <Tooltip>
            <TooltipTrigger>
                {#snippet child({ props })}
                    <InputGroupAddon {...props}>
                        <InputGroupButton variant="ghost" aria-label="Help" size="icon-xs">
                            <Icon name="circle-question-mark" />
                        </InputGroupButton>
                    </InputGroupAddon>
                {/snippet}
            </TooltipTrigger>
            <TooltipContent side="left">
                <p>Click for help with API keys</p>
            </TooltipContent>
        </Tooltip>
    </InputGroup>
</div>
