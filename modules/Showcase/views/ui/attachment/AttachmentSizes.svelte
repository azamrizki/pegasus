<script lang="ts">
    /**
     * define import
     */
    import { Attachment, AttachmentContent, AttachmentDescription, AttachmentMedia, AttachmentTitle } from '@/frontend/components/ui/attachment';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<div class="mx-auto flex w-full max-w-sm flex-col gap-3 py-12">
    <Attachment size="default" class="w-full">
        <AttachmentMedia>
            <Icon name="file-text" />
        </AttachmentMedia>
        <AttachmentContent>
            <AttachmentTitle>Default attachment</AttachmentTitle>
            <AttachmentDescription>PDF · 2.4 MB</AttachmentDescription>
        </AttachmentContent>
    </Attachment>
    <Attachment size="sm" class="w-full">
        <AttachmentMedia>
            <Icon name="file-text" />
        </AttachmentMedia>
        <AttachmentContent>
            <AttachmentTitle>Small attachment</AttachmentTitle>
            <AttachmentDescription>PDF · 2.4 MB</AttachmentDescription>
        </AttachmentContent>
    </Attachment>
    <Attachment size="xs" class="w-full">
        <AttachmentMedia>
            <Icon name="file-text" />
        </AttachmentMedia>
        <AttachmentContent>
            <AttachmentTitle>Extra small attachment</AttachmentTitle>
        </AttachmentContent>
    </Attachment>
</div>
