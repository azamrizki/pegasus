<script lang="ts">
    /**
     * define import
     */
    import { Bubble, BubbleContent, BubbleReactions } from '@/frontend/components/ui/bubble';
</script>

<div class="flex w-full max-w-sm flex-col gap-12 py-12">
    <Bubble>
        <BubbleContent>This is the default primary bubble.</BubbleContent>
    </Bubble>
    <Bubble variant="secondary" align="end">
        <BubbleContent>This is the secondary variant.</BubbleContent>
    </Bubble>
    <Bubble variant="muted">
        <BubbleContent>This one is muted. It uses a lower emphasis color for the chat bubble.</BubbleContent>
        <BubbleReactions role="img" aria-label="Reaction: thumbs up">
            <span>👍</span>
        </BubbleReactions>
    </Bubble>
    <Bubble variant="tinted" align="end">
        <BubbleContent>This one is tinted. The tint is a softer color derived from the primary color.</BubbleContent>
    </Bubble>
    <Bubble variant="outline">
        <BubbleContent>We can also use an outlined variant.</BubbleContent>
    </Bubble>
    <Bubble variant="destructive" align="end">
        <BubbleContent>Or a destructive variant with a reaction.</BubbleContent>
        <BubbleReactions role="img" aria-label="Reaction: fire">
            <span>🔥</span>
        </BubbleReactions>
    </Bubble>
    <!-- The docs render this text through a Markdown component; the rendered markup is written out by hand. -->
    <Bubble variant="ghost">
        <BubbleContent>
            <div data-slot="markdown" class="flex w-full min-w-0 flex-col gap-3 overflow-hidden">
                <p>Ghost bubbles work for assistant text, <strong>markdown</strong>, and other content that should not be framed.</p>
                <p>
                    This is perfect for assistant messages that should not have a frame and can take the full width of the container. You can also render <code
                        class="rounded-sm bg-muted px-1 py-0.5 font-mono text-[0.9em]">code</code
                    > in it.
                </p>
                <p>Ghost bubbles are full width and can take the full width of the container.</p>
            </div>
        </BubbleContent>
    </Bubble>
</div>
