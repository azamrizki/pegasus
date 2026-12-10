<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Item, ItemActions, ItemContent, ItemDescription, ItemMedia, ItemTitle } from '@/frontend/components/ui/item';
</script>

<div class="flex w-full max-w-md flex-col gap-6">
    <Item variant="outline">
        <ItemContent>
            <ItemTitle>Basic Item</ItemTitle>
            <ItemDescription>A simple item with title and description.</ItemDescription>
        </ItemContent>
        <ItemActions>
            <Button variant="outline" size="sm">Action</Button>
        </ItemActions>
    </Item>
    <Item variant="outline" size="sm">
        {#snippet child({ props })}
            <!-- svelte-ignore a11y_invalid_attribute -->
            <a href="#" {...props}>
                <ItemMedia>
                    <Icon name="badge-check" class="size-5" />
                </ItemMedia>
                <ItemContent>
                    <ItemTitle>Your profile has been verified.</ItemTitle>
                </ItemContent>
                <ItemActions>
                    <Icon name="chevron-right" class="size-4" />
                </ItemActions>
            </a>
        {/snippet}
    </Item>
</div>
