<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import { Item, ItemActions, ItemContent, ItemDescription, ItemFooter, ItemMedia, ItemTitle } from '@/frontend/components/ui/item';
    import { Progress } from '@/frontend/components/ui/progress';
    import { Spinner } from '@/frontend/components/ui/spinner';
</script>

<div class="flex w-full max-w-md flex-col gap-4 [--radius:1rem]">
    <Item variant="outline">
        <ItemMedia variant="icon">
            <Spinner />
        </ItemMedia>
        <ItemContent>
            <ItemTitle>Downloading...</ItemTitle>
            <ItemDescription>129 MB / 1000 MB</ItemDescription>
        </ItemContent>
        <ItemActions class="hidden sm:flex">
            <Button variant="outline" size="sm">Cancel</Button>
        </ItemActions>
        <ItemFooter>
            <Progress value={75} />
        </ItemFooter>
    </Item>
</div>
