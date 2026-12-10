<script lang="ts">
    /**
     * define import
     */
    import type { BubbleVariant } from '@/frontend/components/ui/bubble';

    import { Bubble, BubbleContent } from '@/frontend/components/ui/bubble';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Marker, MarkerContent } from '@/frontend/components/ui/marker';
    import { Message, MessageContent, MessageHeader } from '@/frontend/components/ui/message';
    import {
        MessageScroller,
        MessageScrollerButton,
        MessageScrollerContent,
        MessageScrollerItem,
        MessageScrollerProvider,
        MessageScrollerViewport,
    } from '@/frontend/components/ui/message-scroller';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    /**
     * define types
     */
    type GroupChatItem =
        | { id: string; type: 'event'; text: string; scrollAnchor?: boolean }
        | { id: string; type: 'message'; sender: string; role: 'assistant' | 'participant'; text: string; scrollAnchor?: boolean };

    /**
     * define variable
     *
     * `p-(--card-spacing)` (a radix-rhea card variable new-york-v4 doesn't have) is the card's p-6.
     */
    const currentUser = 'Grace';

    const initialItems: GroupChatItem[] = [
        {
            id: 'group-1',
            type: 'message',
            sender: 'Grace',
            role: 'participant',
            text: '@mary, the astrophage line keeps matching Venus energy output. Can you check my math?',
        },
        {
            id: 'group-2',
            type: 'message',
            sender: 'Mary (Agent)',
            role: 'assistant',
            text: 'Yes. Confirmed. The curve points to a microorganism harvesting stellar energy and breeding near carbon dioxide. If @rocky agrees, this is the clue we need.',
        },
        { id: 'group-3', type: 'message', sender: 'Grace', role: 'participant', text: 'ping @rocky', scrollAnchor: true },
    ];

    const rockyMarker: GroupChatItem = { id: 'group-4', type: 'event', text: 'Rocky has joined the chat', scrollAnchor: true };

    const rockyMessage: GroupChatItem = {
        id: 'group-5',
        type: 'message',
        sender: 'Rocky',
        role: 'participant',
        text: 'Amaze. Astrophage eats light, makes heat, goes to carbon dioxide. Rocky has fuel model. Grace is smart.',
    };

    let demoKey = $state(0);
    let rockyTurn = $state<'idle' | 'marker' | 'message'>('idle');

    const items = $derived(rockyTurn === 'message' ? [...initialItems, rockyMarker, rockyMessage] : rockyTurn === 'marker' ? [...initialItems, rockyMarker] : initialItems);
    const buttonLabel = $derived(rockyTurn === 'idle' ? 'Add Rocky' : 'Send Message as Rocky');
    const isComplete = $derived(rockyTurn === 'message');

    /**
     * the bubble variant for a sender: mine muted, the agent ghost, other people tinted
     */
    function variantFor(item: Extract<GroupChatItem, { type: 'message' }>): BubbleVariant {
        if (item.sender === currentUser) return 'muted';

        return item.role === 'assistant' ? 'ghost' : 'tinted';
    }

    /**
     * back to the opening transcript, with a fresh scroller
     */
    function reset() {
        rockyTurn = 'idle';
        demoKey += 1;
    }
</script>

<MessageScrollerProvider>
    <div class="relative flex flex-col gap-4">
        <Card class="mx-auto h-140 w-full max-w-sm gap-0">
            <CardHeader class="gap-1 border-b">
                <CardTitle>Group Chat</CardTitle>
                <CardDescription>A group chat with several participants and an assistant. The Marker is marked as a turn.</CardDescription>
                <CardAction>
                    <Tooltip>
                        <TooltipTrigger onclick={reset}>
                            {#snippet child({ props })}
                                <Button type="button" variant="outline" size="icon" aria-label="Reset conversation" disabled={rockyTurn === 'idle'} {...props}>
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
            <CardContent class="min-h-0 flex-1 p-0">
                <MessageScrollerProvider>
                    {#key demoKey}
                        <MessageScroller>
                            <MessageScrollerViewport>
                                <MessageScrollerContent class="p-6">
                                    {#each items as item (item.id)}
                                        {#if item.type === 'message'}
                                            {@const isCurrentUser = item.sender === currentUser}
                                            <MessageScrollerItem messageId={item.id} scrollAnchor={item.scrollAnchor}>
                                                <Message align={isCurrentUser ? 'end' : 'start'}>
                                                    <MessageContent>
                                                        {#if !isCurrentUser}
                                                            <MessageHeader>{item.sender}</MessageHeader>
                                                        {/if}
                                                        <Bubble variant={variantFor(item)}>
                                                            <BubbleContent>{item.text}</BubbleContent>
                                                        </Bubble>
                                                    </MessageContent>
                                                </Message>
                                            </MessageScrollerItem>
                                        {:else}
                                            <MessageScrollerItem scrollAnchor={item.scrollAnchor ?? false}>
                                                <Marker variant="separator">
                                                    <MarkerContent>{item.text}</MarkerContent>
                                                </Marker>
                                            </MessageScrollerItem>
                                        {/if}
                                    {/each}
                                </MessageScrollerContent>
                            </MessageScrollerViewport>
                            <MessageScrollerButton />
                        </MessageScroller>
                    {/key}
                </MessageScrollerProvider>
            </CardContent>
            <CardFooter class="flex flex-col items-center gap-2 border-t">
                <Button
                    type="button"
                    disabled={isComplete}
                    onclick={() => (rockyTurn = rockyTurn === 'idle' ? 'marker' : 'message')}
                    class="w-full"
                    variant="secondary"
                >
                    {buttonLabel}
                </Button>
                <p class="text-xs text-muted-foreground">
                    {rockyTurn === 'idle' ? 'This will create a marker and make it the anchor' : "Now send Rocky's reply into the conversation"}
                </p>
            </CardFooter>
        </Card>
        <div class="mx-auto max-w-sm px-0.5 text-center text-xs text-balance text-muted-foreground">
            When a user joins, a marker is created. scrollAnchor on the marker marks it as the next turn
        </div>
    </div>
</MessageScrollerProvider>
