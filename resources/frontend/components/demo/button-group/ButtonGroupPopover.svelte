<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { ButtonGroup } from '@/frontend/components/ui/button-group';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import { Separator } from '@/frontend/components/ui/separator';
    import { Textarea } from '@/frontend/components/ui/textarea';
</script>

<ButtonGroup>
    <Button variant="outline">
        <Icon name="bot" /> Copilot
    </Button>
    <Popover>
        <PopoverTrigger>
            {#snippet child({ props })}
                <Button variant="outline" size="icon" aria-label="Open Popover" {...props}>
                    <Icon name="chevron-down" />
                </Button>
            {/snippet}
        </PopoverTrigger>
        <PopoverContent align="end" class="rounded-xl p-0 text-sm">
            <div class="px-4 py-3">
                <div class="text-sm font-medium">Agent Tasks</div>
            </div>
            <Separator />
            <div class="p-4 text-sm *:[p:not(:last-child)]:mb-2">
                <Textarea placeholder="Describe your task in natural language." class="mb-4 resize-none" />
                <p class="font-medium">Start a new task with Copilot</p>
                <p class="text-muted-foreground">
                    Describe your task in natural language. Copilot will work in the background and open a pull request for your review.
                </p>
            </div>
        </PopoverContent>
    </Popover>
</ButtonGroup>
