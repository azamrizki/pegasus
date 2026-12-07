<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    /**
     * define variable
     */
    let voiceEnabled = $state(false);
</script>

<ButtonGroup class="[--radius:9999rem]">
    <ButtonGroup>
        <Button variant="outline" size="icon">
            <Icon name="plus" />
        </Button>
    </ButtonGroup>
    <ButtonGroup>
        <InputGroup>
            <InputGroupInput placeholder={voiceEnabled ? 'Record and send audio...' : 'Send a message...'} disabled={voiceEnabled} />
            <InputGroupAddon align="inline-end">
                <Tooltip>
                    <TooltipTrigger onclick={() => (voiceEnabled = !voiceEnabled)}>
                        {#snippet child({ props })}
                            <InputGroupButton
                                size="icon-xs"
                                data-active={voiceEnabled}
                                class="data-[active=true]:bg-orange-100 data-[active=true]:text-orange-700 dark:data-[active=true]:bg-orange-800 dark:data-[active=true]:text-orange-100"
                                aria-pressed={voiceEnabled}
                                {...props}
                            >
                                <Icon name="audio-lines" />
                            </InputGroupButton>
                        {/snippet}
                    </TooltipTrigger>
                    <TooltipContent>Voice Mode</TooltipContent>
                </Tooltip>
            </InputGroupAddon>
        </InputGroup>
    </ButtonGroup>
</ButtonGroup>
