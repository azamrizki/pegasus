<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/frontend/components/ui/collapsible';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define variable
     */
    let isOpen = $state(false);
</script>

<Collapsible bind:open={isOpen} class="flex w-[350px] flex-col gap-2">
    <div class="flex items-center justify-between gap-4 px-4">
        <h4 class="text-sm font-semibold">@peduarte starred 3 repositories</h4>
        <CollapsibleTrigger>
            {#snippet child({ props })}
                <Button variant="ghost" size="icon" class="size-8" {...props}>
                    <Icon name="chevrons-up-down" />
                    <span class="sr-only">Toggle</span>
                </Button>
            {/snippet}
        </CollapsibleTrigger>
    </div>
    <div class="rounded-md border px-4 py-2 font-mono text-sm">@radix-ui/primitives</div>
    <CollapsibleContent class="flex flex-col gap-2">
        <div class="rounded-md border px-4 py-2 font-mono text-sm">@radix-ui/colors</div>
        <div class="rounded-md border px-4 py-2 font-mono text-sm">@stitches/react</div>
    </CollapsibleContent>
</Collapsible>
