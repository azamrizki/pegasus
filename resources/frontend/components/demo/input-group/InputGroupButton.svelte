<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';

    /**
     * define variable
     *
     * `isCopied` mirrors shadcn's useCopyToClipboard hook: true for 2s after a successful copy.
     */
    let isCopied = $state(false);
    let isFavorite = $state(false);

    /**
     * write the value to the clipboard and show the check icon for a moment
     */
    function copyToClipboard(value: string) {
        if (!navigator.clipboard?.writeText || !value) return;
        navigator.clipboard.writeText(value).then(() => {
            isCopied = true;
            setTimeout(() => (isCopied = false), 2000);
        }, console.error);
    }
</script>

<div class="grid w-full max-w-sm gap-6">
    <InputGroup>
        <InputGroupInput placeholder="https://x.com/shadcn" readonly />
        <InputGroupAddon align="inline-end">
            <InputGroupButton aria-label="Copy" title="Copy" size="icon-xs" onclick={() => copyToClipboard('https://x.com/shadcn')}>
                {#if isCopied}
                    <Icon name="tabler:check" />
                {:else}
                    <Icon name="tabler:copy" />
                {/if}
            </InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
    <InputGroup class="[--radius:9999px]">
        <Popover>
            <PopoverTrigger>
                {#snippet child({ props })}
                    <InputGroupAddon {...props}>
                        <InputGroupButton variant="secondary" size="icon-xs">
                            <Icon name="tabler:info-circle" />
                        </InputGroupButton>
                    </InputGroupAddon>
                {/snippet}
            </PopoverTrigger>
            <PopoverContent align="start" class="flex flex-col gap-1 rounded-xl text-sm">
                <p class="font-medium">Your connection is not secure.</p>
                <p>You should not enter any sensitive information on this site.</p>
            </PopoverContent>
        </Popover>
        <InputGroupAddon class="pl-1.5 text-muted-foreground">https://</InputGroupAddon>
        <InputGroupInput id="input-secure-19" />
        <InputGroupAddon align="inline-end">
            <InputGroupButton onclick={() => (isFavorite = !isFavorite)} size="icon-xs">
                <Icon name="tabler:star" data-favorite={isFavorite} class="data-[favorite=true]:fill-blue-600 data-[favorite=true]:stroke-blue-600" />
            </InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
    <InputGroup>
        <InputGroupInput placeholder="Type to search..." />
        <InputGroupAddon align="inline-end">
            <InputGroupButton variant="secondary">Search</InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
</div>
