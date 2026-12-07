<script lang="ts">
    /**
     * define import
     */
    import type { MessageAnimationId } from './parts/animations';

    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
    import {
        MessageScroller,
        MessageScrollerButton,
        MessageScrollerContent,
        MessageScrollerProvider,
        MessageScrollerViewport,
    } from '@/frontend/components/ui/message-scroller';
    import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';

    import MessageAnimated from './parts/MessageAnimated.svelte';

    import { MESSAGE_ANIMATIONS } from './parts/animations';
    import { ScriptedChat, useChat } from './parts/chat.svelte';

    /**
     * define variable
     *
     * The docs animate the user rows with motion presets; parts/animations.ts plays the same entrances with
     * the Web Animations API. `p-(--card-spacing)` is the card's p-6.
     */
    const chat = new ScriptedChat()
        .user('Can user messages pop in like iMessage without breaking anchoring?')
        .sleep(1000)
        .assistant(
            'Yes. Animate the user row with transform and opacity, and let the assistant response stream normally below it.\n\nThat keeps the row measurement predictable while still giving the newly sent bubble a more tactile entrance.',
        )
        .user('What makes the animation feel more like iMessage?')
        .sleep(1000)
        .assistant(
            'Use a quick spring from the trailing edge: a little scale, a small upward move, and no layout animation.\n\nThe bubble feels tactile, but the measured row stays predictable, so anchoring and auto-scroll do not have to fight a changing layout.',
        )
        .user('Can I switch between presets while testing the same thread?')
        .sleep(1000)
        .assistant(
            'Yes. Keep the conversation in place while you change the preset, then send the next message to compare the new entrance against the same context.\n\nThat makes it easier to judge the difference between a subtle fade, a snappy pop, and a more dramatic 3D tilt without rebuilding the scenario each time.',
        );

    const initialMessages = chat.get(0);
    const session = useChat(chat, { messages: initialMessages, delayMs: 15 });

    let presetId = $state<MessageAnimationId>('fade');
    const nextMessage = $derived(chat.next(session.messages));
    const isBusy = $derived(session.status === 'submitted' || session.status === 'streaming');
    const preset = $derived(MESSAGE_ANIMATIONS[presetId]);

    /**
     * send the next scripted message
     */
    function send() {
        if (!nextMessage || isBusy) return;

        void session.sendMessage(nextMessage);
    }
</script>

<div class="relative flex flex-col gap-4">
    <Card class="mx-auto h-140 w-full max-w-sm gap-0">
        <CardHeader class="border-b">
            <CardTitle>Animation</CardTitle>
            <CardDescription>Choose how user messages are animated when they are added to the conversation.</CardDescription>
            <CardAction class="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label="Reset animated messages"
                    disabled={session.messages.length === 0 || isBusy}
                    onclick={() => session.setMessages(initialMessages)}
                >
                    <Icon name="rotate-cw" />
                </Button>
            </CardAction>
        </CardHeader>
        <CardContent class="min-h-0 flex-1 overflow-hidden p-0">
            {#if session.messages.length === 0}
                <Empty class="h-full">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <Icon name="message-circle-dashed" />
                        </EmptyMedia>
                        <EmptyTitle>No Messages Yet</EmptyTitle>
                        <EmptyDescription>Click the button below to send the first message.</EmptyDescription>
                    </EmptyHeader>
                </Empty>
            {:else}
                <MessageScrollerProvider>
                    <MessageScroller>
                        <MessageScrollerViewport>
                            <MessageScrollerContent aria-busy={isBusy} class="p-6">
                                {#each session.messages as message (message.id)}
                                    <MessageAnimated {message} animationPreset={preset} userVariant="muted" assistantVariant="ghost" />
                                {/each}
                            </MessageScrollerContent>
                        </MessageScrollerViewport>
                        <MessageScrollerButton />
                    </MessageScroller>
                </MessageScrollerProvider>
            {/if}
        </CardContent>
        <CardFooter class="border-t">
            <Select value={presetId} onValueChange={(value) => (presetId = value as MessageAnimationId)}>
                <SelectTrigger aria-label="Animation preset">
                    <SelectValue>{preset.name}</SelectValue>
                </SelectTrigger>
                <SelectContent align="start" side="top" position="popper">
                    <SelectGroup>
                        {#each Object.values(MESSAGE_ANIMATIONS) as animation (animation.id)}
                            <SelectItem value={animation.id}>{animation.name}</SelectItem>
                        {/each}
                    </SelectGroup>
                </SelectContent>
            </Select>
            <Button type="button" size="icon" class="ml-auto" disabled={!nextMessage || isBusy} onclick={send}>
                <Icon name="arrow-up" />
                <span class="sr-only">Send Message</span>
            </Button>
        </CardFooter>
    </Card>
    <div class="mx-auto max-w-sm px-0.5 text-center text-xs text-balance text-muted-foreground">Select an animation then click send to see it in action.</div>
</div>
