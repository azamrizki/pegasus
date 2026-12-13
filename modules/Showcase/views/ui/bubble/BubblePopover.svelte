<script lang="ts">
    /**
     * define import
     */
    import { Bubble, BubbleContent, BubbleReactions } from '@/frontend/components/ui/bubble';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverDescription, PopoverHeader, PopoverTitle, PopoverTrigger } from '@/frontend/components/ui/popover';
</script>

<div class="flex w-full max-w-sm flex-col gap-4 py-12">
    <Bubble align="end">
        <BubbleContent>Run the build script.</BubbleContent>
    </Bubble>
    <Bubble variant="destructive">
        <BubbleContent>Failed to run the command.</BubbleContent>
        <BubbleReactions>
            <Popover>
                <PopoverTrigger>
                    {#snippet child({ props })}
                        <Button variant="ghost" size="icon-xs" aria-label="Show error details" class="aria-expanded:text-destructive" {...props}>
                            <Icon name="info" />
                        </Button>
                    {/snippet}
                </PopoverTrigger>
                <PopoverContent>
                    <PopoverHeader>
                        <PopoverTitle class="text-sm">Command failed with exit code 1</PopoverTitle>
                        <PopoverDescription class="text-sm">ENOENT: no such file or directory, open pnpm-lock.yaml</PopoverDescription>
                    </PopoverHeader>
                </PopoverContent>
            </Popover>
        </BubbleReactions>
    </Bubble>
</div>
