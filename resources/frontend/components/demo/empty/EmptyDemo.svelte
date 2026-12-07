<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<Empty>
    <EmptyHeader>
        <EmptyMedia variant="icon">
            <Icon name="tabler:folder-code" />
        </EmptyMedia>
        <EmptyTitle>No Projects Yet</EmptyTitle>
        <EmptyDescription>You haven't created any projects yet. Get started by creating your first project.</EmptyDescription>
    </EmptyHeader>
    <EmptyContent>
        <div class="flex gap-2">
            <Button>Create Project</Button>
            <Button variant="outline">Import Project</Button>
        </div>
    </EmptyContent>
    <Button variant="link" href="#" class="text-muted-foreground" size="sm">
        Learn More <Icon name="arrow-up-right" />
    </Button>
</Empty>
