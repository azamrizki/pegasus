<script lang="ts">
    /**
     * define import
     */
    import type { ChatMessage } from './chat.svelte';

    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { useMessageScroller } from '@/frontend/components/ui/message-scroller';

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
</script>

<DropdownMenu>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button type="button" variant="secondary" {...props}>Jump to...</Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end" side="bottom" class="w-64">
        <DropdownMenuLabel>Conversations</DropdownMenuLabel>
        {#each messages as message (message.id)}
            <DropdownMenuItem onSelect={() => scrollToMessage(message.id, { align: 'start', behavior: 'smooth' })}>
                <span class="line-clamp-1 min-w-0">{getTrimmedMessageText(message)}</span>
            </DropdownMenuItem>
        {/each}
    </DropdownMenuContent>
</DropdownMenu>
