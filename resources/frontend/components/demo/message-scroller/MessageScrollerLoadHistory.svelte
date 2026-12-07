<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Marker, MarkerContent } from '@/frontend/components/ui/marker';
    import {
        MessageScroller,
        MessageScrollerButton,
        MessageScrollerContent,
        MessageScrollerItem,
        MessageScrollerProvider,
        MessageScrollerViewport,
    } from '@/frontend/components/ui/message-scroller';
    import { Toaster, toast } from '@/frontend/components/ui/sonner';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    import Portal from '@/frontend/components/core/Portal.svelte';
    import TranscriptRow from './parts/TranscriptRow.svelte';

    import { ScriptedChat } from './parts/chat.svelte';
    import { useSiteToaster } from '@/frontend/components/demo/sonner/siteToaster.svelte';

    /**
     * define initialization
     */
    const site = useSiteToaster();

    /**
     * define variable
     *
     * `p-(--card-spacing)` (a radix-rhea card variable new-york-v4 doesn't have) is the card's p-6.
     */
    const chat = new ScriptedChat()
        .user('Can you summarize the incident channel?')
        .assistant(
            'The first alert was a delayed export job. It started backing up around 09:42 UTC and triggered the warning once the retry queue crossed the threshold.\n\nNo customer-facing checkout paths were affected, but exports for larger workspaces were running about 12 minutes behind.',
        )
        .user('Was checkout affected?')
        .assistant(
            'No checkout errors were reported. Payment authorization, order creation, and confirmation emails stayed inside their normal latency bands.\n\nThe only elevated metric was export queue depth, which maps to analytics downloads instead of checkout.',
        )
        .user('What changed in the last deploy?')
        .assistant(
            'Only the export queue worker changed. The deploy moved large CSV jobs onto the shared retry policy, which made each failed attempt hold a worker slot longer than before.\n\nThe app deploy did not include checkout, pricing, or billing API changes.',
        )
        .user('Do we need to roll back?')
        .assistant(
            'Not yet. Queue depth is recovering after we reduced retry concurrency, and the oldest pending job is now under five minutes old.\n\nKeep rollback ready if the queue starts climbing again, but the current trend points toward recovery.',
        )
        .user('Keep watching for customer-visible issues.')
        .assistant(
            'I will watch the queue and support tags for another 15 minutes. I am tracking export failures, delayed download requests, and any support thread that mentions missing reports.\n\nIf those stay quiet through the next batch window, we can close this as an internal degradation.',
        );

    const history = chat.get();
    const INITIAL_VISIBLE_COUNT = 5;

    let demoKey = $state(0);
    let visibleCount = $state(INITIAL_VISIBLE_COUNT);

    const visibleMessages = $derived(history.slice(-visibleCount));
    const canLoadHistory = $derived(visibleCount < history.length);

    /**
     * back to the last five messages, with a fresh scroller
     */
    function reset() {
        visibleCount = INITIAL_VISIBLE_COUNT;
        demoKey += 1;
    }

    /**
     * prepend the rest of the conversation
     */
    function loadHistory() {
        visibleCount = history.length;
        toast('History loaded', { description: 'Scroll up to see earlier messages.' });
    }
</script>

<MessageScrollerProvider>
    <div class="relative flex flex-col gap-4">
        <Card class="mx-auto h-140 w-full max-w-sm gap-0">
            <CardHeader class="gap-1 border-b">
                <CardTitle>Load History</CardTitle>
                <CardDescription>Prepended messages keep your place.</CardDescription>
                <CardAction>
                    <Tooltip>
                        <TooltipTrigger onclick={reset}>
                            {#snippet child({ props })}
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    aria-label="Reset loaded messages"
                                    disabled={visibleCount === INITIAL_VISIBLE_COUNT}
                                    {...props}
                                >
                                    <Icon name="rotate-cw" />
                                </Button>
                            {/snippet}
                        </TooltipTrigger>
                        <TooltipContent>
                            <p>Reset</p>
                        </TooltipContent>
                    </Tooltip>
                </CardAction>
            </CardHeader>
            <CardContent class="flex-1 overflow-hidden p-0">
                {#key demoKey}
                    <MessageScroller>
                        <MessageScrollerViewport>
                            <MessageScrollerContent class="p-6">
                                {#each visibleMessages as message (message.id)}
                                    <TranscriptRow {message} />
                                {/each}
                                <MessageScrollerItem scrollAnchor={false}>
                                    <Marker variant="separator">
                                        <MarkerContent>End of Conversation</MarkerContent>
                                    </Marker>
                                </MessageScrollerItem>
                            </MessageScrollerContent>
                        </MessageScrollerViewport>
                        <MessageScrollerButton />
                    </MessageScroller>
                {/key}
            </CardContent>
            <CardFooter class="flex flex-col items-center gap-2 border-t">
                <Button type="button" disabled={!canLoadHistory} onclick={loadHistory} class="w-full" variant="secondary">
                    {canLoadHistory ? 'Load History' : 'History Loaded'}
                </Button>
                <p class="text-xs text-muted-foreground">Restore earlier messages while keeping your place.</p>
            </CardFooter>
        </Card>
        <div class="mx-auto max-w-sm px-0.5 text-center text-xs text-balance text-muted-foreground">Click Load History to load the entire conversation</div>
    </div>
</MessageScrollerProvider>

{#if site.active}
    <Portal>
        <Toaster position="top-center" toastOptions={{ classNames: { toast: 'cn-toast' } }} />
    </Portal>
{/if}
