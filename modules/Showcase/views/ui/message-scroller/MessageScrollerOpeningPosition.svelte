<script lang="ts">
    /**
     * define import
     */
    import type { ChatMessage } from './parts/chat.svelte';
    import type { MessageScrollerDefaultScrollPosition } from '@/frontend/components/ui/message-scroller';

    import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { MessageScrollerProvider } from '@/frontend/components/ui/message-scroller';
    import { Tabs, TabsList, TabsTrigger } from '@/frontend/components/ui/tabs';

    import OpeningPositionScroller from './parts/OpeningPositionScroller.svelte';

    /**
     * define variable
     */
    const messages: ChatMessage[] = [
        { id: 'open-1', role: 'user', text: 'This is the first message the user sent in the conversation.' },
        { id: 'open-2', role: 'assistant', text: 'Workspace creation rose 8%, but first invite completion only rose 2%.' },
        { id: 'open-3', role: 'user', text: 'This is the last message the user sent in the conversation.' },
        {
            id: 'open-4',
            role: 'assistant',
            text: 'Start with the invite step. Teams are creating workspaces but waiting to add collaborators.\n\nRecommended follow-up:\n\n1. Compare invite drop-off by account size.\n2. Check whether users who skip invites still return within 24 hours.\n3. Review the empty-state copy on the first project screen.\n4. Segment activation by template, since template users may not need invites right away.\n\nIf that pattern holds, the next experiment should make collaboration useful earlier instead of prompting for invites harder.',
        },
    ];

    const positions: { value: MessageScrollerDefaultScrollPosition; label: string }[] = [
        { value: 'start', label: 'start' },
        { value: 'end', label: 'end' },
        { value: 'last-anchor', label: 'last-anchor' },
    ];

    let positionKey = $state(0);
    let position = $state<MessageScrollerDefaultScrollPosition>('last-anchor');

    /**
     * pick an opening position and jump to it
     */
    function handleValueChange(value: string) {
        if (value !== 'start' && value !== 'end' && value !== 'last-anchor') return;

        position = value;
        positionKey += 1;
    }
</script>

<div class="relative flex flex-col gap-4">
    <Card class="mx-auto h-140 w-full max-w-sm gap-0">
        <CardHeader class="gap-1 border-b">
            <CardTitle>Opening Position</CardTitle>
            <CardDescription>Choose where a saved transcript opens.</CardDescription>
        </CardHeader>
        <CardContent class="flex-1 overflow-hidden p-0">
            <MessageScrollerProvider>
                <OpeningPositionScroller {messages} {position} {positionKey} />
            </MessageScrollerProvider>
        </CardContent>
        <CardFooter class="flex items-center justify-center border-t">
            <Tabs value={position} onValueChange={handleValueChange} class="w-full">
                <TabsList class="w-full">
                    {#each positions as option (option.value)}
                        <TabsTrigger value={option.value}>{option.label}</TabsTrigger>
                    {/each}
                </TabsList>
            </Tabs>
        </CardFooter>
    </Card>
    <div class="mx-auto max-w-sm px-0.5 text-center text-xs text-muted-foreground">
        Toggle the defaultScrollPosition to see where the transcript starts when you open the thread
    </div>
</div>
