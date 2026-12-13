<script lang="ts">
    /**
     * define import
     */
    import { Bubble, BubbleContent } from '@/frontend/components/ui/bubble';
    import { Message, MessageContent } from '@/frontend/components/ui/message';
</script>

<!-- The docs render the reply through a Markdown component (streamdown); the rendered markup is written out by hand. -->
<div class="flex w-full max-w-sm flex-col gap-8 py-12">
    <Message align="end">
        <MessageContent>
            <Bubble>
                <BubbleContent>How do I render markdown in a message?</BubbleContent>
            </Bubble>
        </MessageContent>
    </Message>
    <Message>
        <MessageContent>
            <Bubble variant="ghost">
                <BubbleContent>
                    <div data-slot="markdown" class="flex w-full min-w-0 flex-col gap-3 overflow-hidden">
                        <p>Here's how to render markdown in a message:</p>
                        <ol class="list-decimal space-y-1 pl-6">
                            <li>Render assistant text through <strong>Markdown</strong>.</li>
                            <li>Keep user messages as plain text.</li>
                            <li>
                                Use a <code class="rounded-sm bg-muted px-1 py-0.5 font-mono text-[0.9em]">ghost</code> bubble so the response is unframed.
                            </li>
                        </ol>
                    </div>
                </BubbleContent>
            </Bubble>
        </MessageContent>
    </Message>
</div>
