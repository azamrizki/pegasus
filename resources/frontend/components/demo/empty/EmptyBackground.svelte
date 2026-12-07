<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<Empty class="h-full bg-gradient-to-b from-muted/50 from-30% to-background">
    <EmptyHeader>
        <EmptyMedia variant="icon">
            <Icon name="tabler:bell" />
        </EmptyMedia>
        <EmptyTitle>No Notifications</EmptyTitle>
        <EmptyDescription>You're all caught up. New notifications will appear here.</EmptyDescription>
    </EmptyHeader>
    <EmptyContent>
        <Button variant="outline" size="sm">
            <Icon name="refresh-ccw" />
            Refresh
        </Button>
    </EmptyContent>
</Empty>
