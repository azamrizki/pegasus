<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton } from '@/frontend/components/ui/input-group';
    import {
        MessageScroller,
        MessageScrollerButton,
        MessageScrollerContent,
        MessageScrollerProvider,
        MessageScrollerViewport,
    } from '@/frontend/components/ui/message-scroller';
    import { Slider } from '@/frontend/components/ui/slider';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    import MessageAnimated from './parts/MessageAnimated.svelte';

    import { getMessageText, ScriptedChat, useChat } from './parts/chat.svelte';

    /**
     * define variable
     *
     * The docs stream this script through the AI SDK; parts/chat.svelte.ts replays it the same way.
     * `p-(--card-spacing)` (a radix-rhea card variable new-york-v4 doesn't have) is the card's p-6.
     */
    const chat = new ScriptedChat()
        .user(
            "I'm building a chat for our app and the scroll behavior is driving me nuts. Every time the AI streams a reply, the whole thread jumps around.",
        )
        .sleep(1000)
        .assistant(
            "That's the classic streaming scroll problem. Wrap your message list in `MessageScroller` and turn on `autoScroll` — the viewport pins to the bottom as tokens arrive, so users always see the latest text land in place.\n\nThe important part: it only auto-scrolls while the reader is already at the bottom. The moment they scroll up to read something earlier, auto-scroll backs off and their position is preserved. You get smooth streaming without fighting the user's intent.",
        )
        .user('Okay, but when someone sends a new message the view still feels jarring — like the whole conversation reloads from the top.')
        .sleep(1000)
        .assistant(
            "MessageScrollerItem fixes that with turn anchoring. Set `scrollAnchor` on the turn that should settle near the top instead of blindly snapping to the document bottom.\n\nIt also leaves a small peek of the previous exchange visible above the anchor, so context isn't lost. The reply starts in view without that disorienting jump you get from a plain overflow container.",
        )
        .user("And if they've scrolled up to re-read an older answer? I don't want to yank them back down.")
        .sleep(1000)
        .assistant(
            "You won't. Auto-scroll only runs when the viewport is already pinned to the bottom, so scrolling up is a deliberate opt-out — their place in the thread stays put even as new tokens keep arriving below.\n\nWhen there is content they haven't seen yet, `MessageScrollerButton` appears at the bottom of the viewport. One tap jumps them back to the newest message and re-engages auto-scroll. Same pattern as Slack or iMessage: quiet when you're caught up, helpful when you're not.",
        )
        .user('Last one — does this work with assistive tech?')
        .sleep(1000)
        .assistant(
            '`MessageScrollerContent` sets `role="log"` and `aria-relevant="additions"` by default, so screen readers announce new messages as they stream in.\n\nThe scroll button is a real `<button>` with an sr-only label, and it\'s removed from the tab order when you\'re already at the bottom — no ghost focus stops.',
        );

    const DEFAULT_PEEK = 64;
    const initialMessages = chat.get(2);
    const session = useChat(chat, { messages: initialMessages, delayMs: 35 });

    let demoKey = $state(0);
    let peek = $state(DEFAULT_PEEK);
    const nextMessage = $derived(chat.next(session.messages));
    const isBusy = $derived(session.status === 'submitted' || session.status === 'streaming');

    /**
     * send the next scripted message
     */
    function handleSubmit(event: SubmitEvent) {
        event.preventDefault();
        if (!nextMessage || isBusy) return;

        void session.sendMessage(nextMessage);
    }

    /**
     * restore the opening transcript and peek, and remount the scroller
     */
    function reset() {
        session.setMessages(initialMessages);
        peek = DEFAULT_PEEK;
        demoKey += 1;
    }
</script>

{#key demoKey}
    <MessageScrollerProvider scrollMargin={24} scrollPreviousItemPeek={peek}>
        <div class="relative flex flex-col gap-4">
            <Card class="mx-auto h-140 w-full max-w-sm gap-0">
                <CardHeader class="gap-1 border-b">
                    <CardTitle>Keeping Context Visible</CardTitle>
                    <CardDescription>New turns keep part of the previous reply in view.</CardDescription>
                    <CardAction>
                        <Tooltip>
                            <TooltipTrigger onclick={reset}>
                                {#snippet child({ props })}
                                    <Button variant="outline" size="icon" aria-label="Reset context example" disabled={isBusy} {...props}>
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
                    <MessageScroller>
                        <MessageScrollerViewport>
                            <MessageScrollerContent aria-busy={isBusy} class="p-6">
                                {#each session.messages as message (message.id)}
                                    <MessageAnimated {message} scrollAnchor={message.role === 'user'} />
                                {/each}
                            </MessageScrollerContent>
                        </MessageScrollerViewport>
                        <MessageScrollerButton />
                    </MessageScroller>
                </CardContent>
                <CardFooter class="flex-col gap-2">
                    <form onsubmit={handleSubmit} class="w-full">
                        <InputGroup>
                            <div class="h-14 w-full px-3 py-2.5">
                                <span class="line-clamp-2 opacity-60 data-[status=ready]:opacity-100" data-status={session.status}>
                                    {#if nextMessage}
                                        {getMessageText(nextMessage)}
                                    {:else}
                                        <span class="text-muted-foreground">No messages queued. Reset the context.</span>
                                    {/if}
                                </span>
                            </div>
                            <InputGroupAddon align="block-end" class="pt-1">
                                <DropdownMenu>
                                    <DropdownMenuTrigger>
                                        {#snippet child({ props })}
                                            <InputGroupButton aria-label="Add files" type="button" size="icon-sm" variant="outline" {...props}>
                                                <Icon name="plus" />
                                            </InputGroupButton>
                                        {/snippet}
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="start" side="top" class="w-44">
                                        <DropdownMenuItem>
                                            <Icon name="paperclip" />
                                            Add Photos & Files
                                        </DropdownMenuItem>
                                        <DropdownMenuSeparator />
                                        <DropdownMenuItem>
                                            <Icon name="image" />
                                            Create Image
                                        </DropdownMenuItem>
                                        <DropdownMenuItem>
                                            <Icon name="telescope" />
                                            Deep Research
                                        </DropdownMenuItem>
                                        <DropdownMenuItem>
                                            <Icon name="globe" />
                                            Web Search
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                                <div class="flex w-28 items-center gap-2">
                                    <span class="text-xs text-muted-foreground tabular-nums">{peek}px</span>
                                    <Slider
                                        aria-label="Previous context peek"
                                        value={[peek]}
                                        min={64}
                                        max={128}
                                        step={1}
                                        disabled={isBusy}
                                        onValueChange={(value) => (peek = value[0] ?? DEFAULT_PEEK)}
                                    />
                                </div>
                                <InputGroupButton type="submit" variant="default" size="icon-sm" disabled={!nextMessage || isBusy} class="ml-auto">
                                    <Icon name="arrow-up" />
                                    <span class="sr-only">Send</span>
                                </InputGroupButton>
                            </InputGroupAddon>
                        </InputGroup>
                    </form>
                </CardFooter>
            </Card>
            <div class="px-0.5 text-center text-xs text-muted-foreground">Adjust the slider and send. Observe the previous message peak</div>
        </div>
    </MessageScrollerProvider>
{/key}
