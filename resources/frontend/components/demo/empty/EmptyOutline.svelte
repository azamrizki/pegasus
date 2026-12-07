<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/components/ui/button';
    import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
    import { Icon } from '@/components/ui/icon';
</script>

<Empty class="border border-dashed">
    <EmptyHeader>
        <EmptyMedia variant="icon">
            <Icon name="tabler:cloud" />
        </EmptyMedia>
        <EmptyTitle>Cloud Storage Empty</EmptyTitle>
        <EmptyDescription>Upload files to your cloud storage to access them anywhere.</EmptyDescription>
    </EmptyHeader>
    <EmptyContent>
        <Button variant="outline" size="sm">Upload Files</Button>
    </EmptyContent>
</Empty>
