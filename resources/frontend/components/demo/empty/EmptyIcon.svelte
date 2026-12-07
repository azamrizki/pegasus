<script lang="ts">
    /**
     * define import
     */
    import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
</script>

<div class="grid gap-8 md:grid-cols-2">
    <Empty>
        <EmptyHeader>
            <EmptyMedia variant="icon">
                <Icon name="tabler:inbox" />
            </EmptyMedia>
            <EmptyTitle>No messages</EmptyTitle>
            <EmptyDescription>Your inbox is empty. New messages will appear here.</EmptyDescription>
        </EmptyHeader>
    </Empty>

    <Empty>
        <EmptyHeader>
            <EmptyMedia variant="icon">
                <Icon name="tabler:star" />
            </EmptyMedia>
            <EmptyTitle>No favorites</EmptyTitle>
            <EmptyDescription>Items you mark as favorites will appear here.</EmptyDescription>
        </EmptyHeader>
    </Empty>

    <Empty>
        <EmptyHeader>
            <EmptyMedia variant="icon">
                <Icon name="tabler:heart" />
            </EmptyMedia>
            <EmptyTitle>No likes yet</EmptyTitle>
            <EmptyDescription>Content you like will be saved here for easy access.</EmptyDescription>
        </EmptyHeader>
    </Empty>

    <Empty>
        <EmptyHeader>
            <EmptyMedia variant="icon">
                <Icon name="tabler:bookmark" />
            </EmptyMedia>
            <EmptyTitle>No bookmarks</EmptyTitle>
            <EmptyDescription>Save interesting content by bookmarking it.</EmptyDescription>
        </EmptyHeader>
    </Empty>
</div>
