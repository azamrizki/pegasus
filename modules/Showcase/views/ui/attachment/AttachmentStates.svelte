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
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';
</script>

<div class="mx-auto flex w-full max-w-sm flex-col gap-2 py-12">
    <Attachment state="idle" class="w-full">
        <AttachmentMedia>
            <Icon name="clock" />
        </AttachmentMedia>
        <AttachmentContent>
            <AttachmentTitle>selected-file.pdf</AttachmentTitle>
            <AttachmentDescription>Ready to upload</AttachmentDescription>
        </AttachmentContent>
        <AttachmentActions>
            <AttachmentAction aria-label="Remove selected-file.pdf">
                <Icon name="x" />
            </AttachmentAction>
        </AttachmentActions>
    </Attachment>
    <Attachment state="uploading" class="w-full">
        <AttachmentMedia>
            <Spinner />
        </AttachmentMedia>
        <AttachmentContent>
            <AttachmentTitle>design-system.zip</AttachmentTitle>
            <AttachmentDescription>Uploading · 64%</AttachmentDescription>
        </AttachmentContent>
        <AttachmentActions>
            <AttachmentAction aria-label="Cancel upload">
                <Icon name="x" />
            </AttachmentAction>
        </AttachmentActions>
    </Attachment>
    <Attachment state="processing" class="w-full">
        <AttachmentMedia>
            <Icon name="file-text" />
        </AttachmentMedia>
        <AttachmentContent>
            <AttachmentTitle>market-research.pdf</AttachmentTitle>
            <AttachmentDescription>Processing document</AttachmentDescription>
        </AttachmentContent>
        <AttachmentActions>
            <AttachmentAction aria-label="Remove market-research.pdf">
                <Icon name="x" />
            </AttachmentAction>
        </AttachmentActions>
    </Attachment>
    <Attachment state="error" class="w-full">
        <AttachmentMedia>
            <Icon name="file-exclamation-point" />
        </AttachmentMedia>
        <AttachmentContent>
            <AttachmentTitle>financial-model.xlsx</AttachmentTitle>
            <AttachmentDescription>Upload failed. Try again.</AttachmentDescription>
        </AttachmentContent>
        <AttachmentActions>
            <AttachmentAction aria-label="Retry upload">
                <Icon name="refresh-cw" />
            </AttachmentAction>
            <AttachmentAction aria-label="Remove financial-model.xlsx">
                <Icon name="x" />
            </AttachmentAction>
        </AttachmentActions>
    </Attachment>
    <Attachment state="done" class="w-full">
        <AttachmentMedia>
            <Icon name="check" />
        </AttachmentMedia>
        <AttachmentContent>
            <AttachmentTitle>uploaded-report.pdf</AttachmentTitle>
            <AttachmentDescription>Uploaded · 1.8 MB</AttachmentDescription>
        </AttachmentContent>
        <AttachmentActions>
            <AttachmentAction aria-label="Remove uploaded-report.pdf">
                <Icon name="x" />
            </AttachmentAction>
        </AttachmentActions>
    </Attachment>
</div>
