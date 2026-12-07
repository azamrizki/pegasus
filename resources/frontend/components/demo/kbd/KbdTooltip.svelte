<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import { Kbd, KbdGroup } from '@/frontend/components/ui/kbd';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';
</script>

<div class="flex flex-wrap gap-4">
    <ButtonGroup>
        <Tooltip>
            <TooltipTrigger>
                {#snippet child({ props })}
                    <Button size="sm" variant="outline" {...props}>Save</Button>
                {/snippet}
            </TooltipTrigger>
            <TooltipContent>
                Save Changes <Kbd>S</Kbd>
            </TooltipContent>
        </Tooltip>
        <Tooltip>
            <TooltipTrigger>
                {#snippet child({ props })}
                    <Button size="sm" variant="outline" {...props}>Print</Button>
                {/snippet}
            </TooltipTrigger>
            <TooltipContent>
                Print Document{' '}
                <KbdGroup>
                    <Kbd>Ctrl</Kbd>
                    <Kbd>P</Kbd>
                </KbdGroup>
            </TooltipContent>
        </Tooltip>
    </ButtonGroup>
</div>
