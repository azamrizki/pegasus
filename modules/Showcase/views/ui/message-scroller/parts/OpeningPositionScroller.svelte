<script lang="ts">
    /**
     * define import
     */
    import type { ChatMessage } from './chat.svelte';
    import type { MessageScrollerDefaultScrollPosition } from '@/frontend/components/ui/message-scroller';

    import {
        MessageScroller,
        MessageScrollerButton,
        MessageScrollerContent,
        MessageScrollerViewport,
        useMessageScroller,
    } from '@/frontend/components/ui/message-scroller';

    import TranscriptRow from './TranscriptRow.svelte';

    /**
     * define types
     */
    interface Props {
        messages: ChatMessage[];
        position: MessageScrollerDefaultScrollPosition;
        positionKey: number;
    }

    /**
     * define props
     */
    let { messages, position, positionKey }: Props = $props();

    /**
     * define initialization
     */
    const { scrollToEnd, scrollToMessage, scrollToStart } = useMessageScroller();

    /**
     * define effect
     *
     * The docs' layout effect: on every pick (positionKey) jump to the chosen opening position on the next frame.
     */
    $effect(() => {
        void positionKey;
        const target = position;

        const frame = requestAnimationFrame(() => {
            if (target === 'start') scrollToStart({ behavior: 'auto' });
            else if (target === 'end') scrollToEnd({ behavior: 'auto' });
            else scrollToMessage('open-3', { align: 'start', behavior: 'auto', scrollMargin: 64 });
        });

        return () => cancelAnimationFrame(frame);
    });
</script>

<MessageScroller>
    <MessageScrollerViewport>
        <MessageScrollerContent class="p-6">
            {#each messages as message (message.id)}
                <TranscriptRow {message} scrollAnchor={message.role === 'user'} />
            {/each}
        </MessageScrollerContent>
    </MessageScrollerViewport>
    <MessageScrollerButton />
</MessageScroller>
