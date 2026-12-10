<script lang="ts">
    /**
     * define import
     */
    import {
        Attachment,
        AttachmentAction,
        AttachmentActions,
        AttachmentContent,
        AttachmentDescription,
        AttachmentMedia,
        AttachmentTitle,
    } from '@/frontend/components/ui/attachment';
    import { Bubble, BubbleContent } from '@/frontend/components/ui/bubble';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Message, MessageContent } from '@/frontend/components/ui/message';
</script>

<div class="flex w-full max-w-sm flex-col gap-8 py-12">
    <Message align="end">
        <MessageContent>
            <Attachment orientation="vertical">
                <AttachmentMedia variant="image">
                    <img src="https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=900&auto=format&fit=crop&q=80" alt="Workspace" />
                </AttachmentMedia>
            </Attachment>
            <Bubble>
                <BubbleContent>Here's the image. Can you add it to the PDF? Use it for the cover page.</BubbleContent>
            </Bubble>
        </MessageContent>
    </Message>
    <Message>
        <MessageContent>
            <Bubble variant="muted">
                <BubbleContent>Done. Here's the PDF with the image added as the cover page.</BubbleContent>
            </Bubble>
            <Attachment>
                <AttachmentMedia>
                    <Icon name="file-text" />
                </AttachmentMedia>
                <AttachmentContent>
                    <AttachmentTitle>sales-dashboard.pdf</AttachmentTitle>
                    <AttachmentDescription>PDF · 2.4 MB</AttachmentDescription>
                </AttachmentContent>
                <AttachmentActions>
                    <AttachmentAction type="button" title="Download" aria-label="Download" size="icon-sm" variant="secondary">
                        <Icon name="download" />
                    </AttachmentAction>
                </AttachmentActions>
            </Attachment>
        </MessageContent>
    </Message>
    <Message align="end">
        <MessageContent>
            <Bubble>
                <BubbleContent>Thanks. Looks good.</BubbleContent>
            </Bubble>
        </MessageContent>
    </Message>
</div>
