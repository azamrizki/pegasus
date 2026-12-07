<script lang="ts">
    /**
     * define import
     */
    import { Bubble, BubbleContent, BubbleGroup } from '@/frontend/components/ui/bubble';
    import { Toaster, toast } from '@/frontend/components/ui/sonner';

    import Portal from '@/frontend/components/core/Portal.svelte';

    import { useSiteToaster } from '@/frontend/components/demo/sonner/siteToaster.svelte';

    /**
     * define initialization
     */
    const site = useSiteToaster();

    /**
     * define variable
     */
    const options = [
        { label: 'I forgot my password', message: 'You clicked forgot password' },
        { label: 'I need help with my subscription', message: 'You clicked help with subscription' },
        { label: 'Something else. Talk to a human.', message: 'You clicked something else. Talk to a human.' },
    ];
</script>

<div class="flex w-full max-w-sm flex-col gap-8 py-12">
    <Bubble variant="muted">
        <BubbleContent>How can I help you today?</BubbleContent>
    </Bubble>
    <BubbleGroup>
        {#each options as option (option.label)}
            <Bubble variant="tinted" align="end">
                <BubbleContent>
                    {#snippet child({ props })}
                        <button {...props} onclick={() => toast(option.message)}>{option.label}</button>
                    {/snippet}
                </BubbleContent>
            </Bubble>
        {/each}
    </BubbleGroup>
</div>

{#if site.active}
    <Portal>
        <Toaster position="top-center" toastOptions={{ classNames: { toast: 'cn-toast' } }} />
    </Portal>
{/if}
