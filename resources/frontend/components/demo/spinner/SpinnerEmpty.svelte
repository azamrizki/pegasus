<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Spinner } from '@/frontend/components/ui/spinner';
</script>

<Empty class="w-full">
    <EmptyHeader>
        <EmptyMedia variant="icon">
            <Spinner />
        </EmptyMedia>
        <EmptyTitle>Processing your request</EmptyTitle>
        <EmptyDescription>Please wait while we process your request. Do not refresh the page.</EmptyDescription>
    </EmptyHeader>
    <EmptyContent>
        <Button variant="outline" size="sm">Cancel</Button>
    </EmptyContent>
</Empty>
