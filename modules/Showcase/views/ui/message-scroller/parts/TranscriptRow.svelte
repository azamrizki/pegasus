<script lang="ts">
    /**
     * define import
     */
    import type { ChatMessage } from './chat.svelte';

    import { Bubble, BubbleContent } from '@/frontend/components/ui/bubble';
    import { Message, MessageContent } from '@/frontend/components/ui/message';
    import { MessageScrollerItem } from '@/frontend/components/ui/message-scroller';

    import { getParagraphs } from './chat.svelte';

    /**
     * define types
     *
     * The row the docs examples write inline: user messages in a muted bubble at the end, replies in a ghost
     * bubble, one paragraph per blank-line block.
     */
    interface Props {
        message: ChatMessage;
        scrollAnchor?: boolean;
    }

    /**
     * define props
     */
    let { message, scrollAnchor = false }: Props = $props();

    /**
     * define variable
     */
    const isUserMessage = $derived(message.role === 'user');
</script>

<MessageScrollerItem messageId={message.id} {scrollAnchor}>
    <Message align={isUserMessage ? 'end' : 'start'}>
        <MessageContent>
            <Bubble variant={isUserMessage ? 'muted' : 'ghost'}>
                <BubbleContent class="space-y-2">
                    <!-- paragraphs have no identity of their own (the docs key them by position too) -->
                    {#each getParagraphs(message.text) as paragraph, index (index)}
                        <p class="whitespace-pre-wrap">{paragraph}</p>
                    {/each}
                </BubbleContent>
            </Bubble>
        </MessageContent>
    </Message>
</MessageScrollerItem>
