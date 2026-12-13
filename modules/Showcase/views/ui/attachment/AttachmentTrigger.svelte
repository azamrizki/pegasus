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
        AttachmentTrigger,
    } from '@/frontend/components/ui/attachment';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/frontend/components/ui/dialog';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<div class="mx-auto w-full max-w-sm py-12">
    <Dialog>
        <Attachment class="w-full">
            <AttachmentMedia>
                <Icon name="file-search" />
            </AttachmentMedia>
            <AttachmentContent>
                <AttachmentTitle>research-summary.pdf</AttachmentTitle>
                <AttachmentDescription>Open preview dialog</AttachmentDescription>
            </AttachmentContent>
            <AttachmentActions>
                <AttachmentAction aria-label="Copy link">
                    <Icon name="copy" />
                </AttachmentAction>
                <AttachmentAction aria-label="Remove research-summary.pdf">
                    <Icon name="x" />
                </AttachmentAction>
            </AttachmentActions>
            <DialogTrigger>
                {#snippet child({ props })}
                    <AttachmentTrigger aria-label="Preview research-summary.pdf" {...props} />
                {/snippet}
            </DialogTrigger>
        </Attachment>
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>research-summary.pdf</DialogTitle>
                <DialogDescription>The attachment trigger fills the card and opens the dialog, while the actions stay independently clickable above it.</DialogDescription>
            </DialogHeader>
        </DialogContent>
    </Dialog>
</div>
