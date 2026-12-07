<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Label } from '@/frontend/components/ui/label';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';
</script>

<div class="grid w-full max-w-sm gap-4">
    <InputGroup>
        <InputGroupInput id="email" placeholder="shadcn" />
        <InputGroupAddon>
            <Label for="email">@</Label>
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupInput id="email-2" placeholder="shadcn@vercel.com" />
        <InputGroupAddon align="block-start">
            <Label for="email-2" class="text-foreground">Email</Label>
            <Tooltip>
                <TooltipTrigger>
                    {#snippet child({ props })}
                        <InputGroupButton variant="ghost" aria-label="Help" class="ml-auto rounded-full" size="icon-xs" {...props}>
                            <Icon name="info" />
                        </InputGroupButton>
                    {/snippet}
                </TooltipTrigger>
                <TooltipContent>
                    <p>We&apos;ll use this to send you notifications</p>
                </TooltipContent>
            </Tooltip>
        </InputGroupAddon>
    </InputGroup>
</div>
