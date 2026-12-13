<script lang="ts">
    /**
     * define import
     */
    import { Bubble, BubbleContent } from '@/frontend/components/ui/bubble';
</script>

<!--
    The docs render these texts through a Markdown component (streamdown); there is no markdown renderer in
    the project, so the rendered markup is written out by hand.
-->
<div class="flex w-full max-w-sm flex-col gap-8 py-12">
    <Bubble align="end" variant="muted">
        <BubbleContent>
            <div data-slot="markdown" class="flex w-full min-w-0 flex-col gap-3 overflow-hidden">
                <p>Hello! Are you actually <strong>thinking</strong>?</p>
            </div>
        </BubbleContent>
    </Bubble>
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
