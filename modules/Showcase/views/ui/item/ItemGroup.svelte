<script lang="ts">
    /**
     * define import
     */
    import { Avatar, AvatarFallback, AvatarImage } from '@/frontend/components/ui/avatar';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Item, ItemActions, ItemContent, ItemDescription, ItemGroup, ItemMedia, ItemSeparator, ItemTitle } from '@/frontend/components/ui/item';

    /**
     * define variable
     */
    const people = [
        { username: 'shadcn', avatar: 'https://github.com/shadcn.png', email: 'shadcn@vercel.com' },
        { username: 'maxleiter', avatar: 'https://github.com/maxleiter.png', email: 'maxleiter@vercel.com' },
        { username: 'evilrabbit', avatar: 'https://github.com/evilrabbit.png', email: 'evilrabbit@vercel.com' },
    ];
</script>

<div class="flex w-full max-w-md flex-col gap-6">
    <ItemGroup>
        {#each people as person, index (person.username)}
            <Item>
                <ItemMedia>
                    <Avatar>
                        <AvatarImage src={person.avatar} class="grayscale" />
                        <AvatarFallback>{person.username.charAt(0)}</AvatarFallback>
                    </Avatar>
                </ItemMedia>
                <ItemContent class="gap-1">
                    <ItemTitle>{person.username}</ItemTitle>
                    <ItemDescription>{person.email}</ItemDescription>
                </ItemContent>
                <ItemActions>
                    <Button variant="ghost" size="icon" class="rounded-full">
                        <Icon name="plus" />
                    </Button>
                </ItemActions>
            </Item>
            {#if index !== people.length - 1}
                <ItemSeparator />
            {/if}
        {/each}
    </ItemGroup>
</div>
