<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Item, ItemActions, ItemContent, ItemDescription, ItemMedia, ItemTitle } from '@/frontend/components/ui/item';
</script>

<div class="flex w-full max-w-lg flex-col gap-6">
    <Item variant="outline">
        <ItemMedia variant="icon">
            <Icon name="shield-exclamation-point" />
        </ItemMedia>
        <ItemContent>
            <ItemTitle>Security Alert</ItemTitle>
            <ItemDescription>New login detected from unknown device.</ItemDescription>
        </ItemContent>
        <ItemActions>
            <Button size="sm" variant="outline">Review</Button>
        </ItemActions>
    </Item>
</div>
