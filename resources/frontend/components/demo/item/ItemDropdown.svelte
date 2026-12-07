<script lang="ts">
    /**
     * define import
     */
    import { Avatar, AvatarFallback, AvatarImage } from '@/frontend/components/ui/avatar';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Item, ItemContent, ItemDescription, ItemMedia, ItemTitle } from '@/frontend/components/ui/item';

    /**
     * define variable
     */
    const people = [
        { username: 'shadcn', avatar: 'https://github.com/shadcn.png', email: 'shadcn@vercel.com' },
        { username: 'maxleiter', avatar: 'https://github.com/maxleiter.png', email: 'maxleiter@vercel.com' },
        { username: 'evilrabbit', avatar: 'https://github.com/evilrabbit.png', email: 'evilrabbit@vercel.com' },
    ];
</script>

<div class="flex min-h-64 w-full max-w-md flex-col items-center gap-6">
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button variant="outline" size="sm" class="w-fit" {...props}>
                    Select <Icon name="chevron-down" />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent class="w-72 [--radius:0.65rem]" align="end">
            {#each people as person (person.username)}
                <DropdownMenuItem class="p-0">
                    <Item size="sm" class="w-full p-2">
                        <ItemMedia>
                            <Avatar class="size-8">
                                <AvatarImage src={person.avatar} class="grayscale" />
                                <AvatarFallback>{person.username.charAt(0)}</AvatarFallback>
                            </Avatar>
                        </ItemMedia>
                        <ItemContent class="gap-0.5">
                            <ItemTitle>{person.username}</ItemTitle>
                            <ItemDescription>{person.email}</ItemDescription>
                        </ItemContent>
                    </Item>
                </DropdownMenuItem>
            {/each}
        </DropdownMenuContent>
    </DropdownMenu>
</div>
