<script lang="ts">
    /**
     * define import
     */
    import type { ChatMessage } from './chat.svelte';

    import { HoverCard, HoverCardContent, HoverCardTrigger } from '@/frontend/components/ui/hover-card';
    import { useMessageScroller, useMessageScrollerVisibility } from '@/frontend/components/ui/message-scroller';

    import { getTrimmedMessageText } from './chat.svelte';

    /**
     * define types
     */
    interface Props {
        messages: ChatMessage[];
    }

    /**
     * define props
     */
    let { messages }: Props = $props();

    /**
     * define initialization
     */
    const { scrollToMessage } = useMessageScroller();
    const visibility = useMessageScrollerVisibility();
</script>

<HoverCard openDelay={0} closeDelay={0}>
    <HoverCardTrigger>
        {#snippet child({ props })}
            <button
                type="button"
                aria-label="Open transcript outline"
                class="flex h-9 w-9 flex-col items-center justify-center gap-1 rounded-md transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
                {...props}
            >
                {#each messages as message (message.id)}
                    <span data-current={message.id === visibility.currentAnchorId} class="h-0.5 w-4 rounded-full bg-muted-foreground/40 data-[current=true]:bg-foreground"></span>
                {/each}
            </button>
        {/snippet}
    </HoverCardTrigger>
    <HoverCardContent align="center" side="left" sideOffset={-28} class="flex w-64 flex-col gap-1 rounded-2xl p-1">
        {#each messages as message (message.id)}
            <button
                type="button"
                aria-current={visibility.currentAnchorId === message.id ? 'location' : undefined}
                class="flex min-h-7 items-center rounded-xl px-2 py-1.5 text-left text-sm transition-colors outline-none hover:bg-accent hover:text-accent-foreground focus-visible:bg-accent focus-visible:text-accent-foreground aria-current:bg-accent aria-current:text-accent-foreground"
                onclick={() => scrollToMessage(message.id, { align: 'start', behavior: 'smooth' })}
            >
                <span class="line-clamp-1 min-w-0">{getTrimmedMessageText(message)}</span>
            </button>
        {/each}
    </HoverCardContent>
</HoverCard>
