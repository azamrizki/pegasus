<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { Item, ItemActions, ItemContent, ItemDescription, ItemTitle } from '@/frontend/components/ui/item';
</script>

<div class="flex w-full max-w-md flex-col gap-4">
    <Item>
        {#snippet child({ props })}
            <!-- svelte-ignore a11y_invalid_attribute -->
            <a href="#" {...props}>
                <ItemContent>
                    <ItemTitle>Visit our documentation</ItemTitle>
                    <ItemDescription>Learn how to get started with our components.</ItemDescription>
                </ItemContent>
                <ItemActions>
                    <Icon name="chevron-right" class="size-4" />
                </ItemActions>
            </a>
        {/snippet}
    </Item>
    <Item variant="outline">
        {#snippet child({ props })}
            <!-- svelte-ignore a11y_invalid_attribute -->
            <a href="#" target="_blank" rel="noopener noreferrer" {...props}>
                <ItemContent>
                    <ItemTitle>External resource</ItemTitle>
                    <ItemDescription>Opens in a new tab with security attributes.</ItemDescription>
                </ItemContent>
                <ItemActions>
                    <Icon name="external-link" class="size-4" />
                </ItemActions>
            </a>
        {/snippet}
    </Item>
</div>
