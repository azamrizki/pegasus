<script lang="ts">
    /**
     * define import
     */
    import { Bubble, BubbleContent } from '@/frontend/components/ui/bubble';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Message, MessageContent, MessageFooter } from '@/frontend/components/ui/message';
</script>

<div class="flex w-full max-w-sm flex-col gap-8 py-12">
    <Message>
        <MessageContent>
            <Bubble variant="muted">
                <BubbleContent>The install failure is coming from the workspace package.</BubbleContent>
            </Bubble>
            <MessageFooter>
                <Button variant="ghost" size="icon" aria-label="Copy" title="Copy">
                    <Icon name="copy" />
                </Button>
                <Button variant="ghost" size="icon" aria-label="Like" title="Like">
                    <Icon name="thumbs-up" />
                </Button>
                <Button variant="ghost" size="icon" aria-label="Dislike" title="Dislike">
                    <Icon name="thumbs-down" />
                </Button>
            </MessageFooter>
        </MessageContent>
    </Message>
    <Message align="end">
        <MessageContent>
            <Bubble>
                <BubbleContent>Okay drop me a link. Taking a look...</BubbleContent>
            </Bubble>
            <MessageFooter class="gap-2">
                <span class="font-normal text-destructive">Failed to send</span>
                <Button variant="ghost" size="icon-xs" title="Retry" aria-label="Retry">
                    <Icon name="refresh-ccw" />
                </Button>
            </MessageFooter>
        </MessageContent>
    </Message>
</div>
