<script lang="ts">
    /**
     * define import
     */
    import { Breadcrumb, BreadcrumbEllipsis, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/frontend/components/ui/breadcrumb';
    import { Button } from '@/frontend/components/ui/button';
    import { Drawer, DrawerClose, DrawerContent, DrawerDescription, DrawerFooter, DrawerHeader, DrawerTitle, DrawerTrigger } from '@/frontend/components/ui/drawer';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { useMediaQuery } from '@/frontend/composables/useMediaQuery.svelte';

    /**
     * define types
     *
     * The example's `text-left` on DrawerHeader is left out: on ui.shadcn.com the header's
     * `group-data-[vaul-drawer-direction=bottom]/drawer-content:text-center` beats it by specificity (the
     * header renders centred), while here that rule sits in @layer components and the utility would win.
     */
    interface Crumb {
        href?: string;
        label: string;
    }

    /**
     * define initialization
     */
    const isDesktop = useMediaQuery('(min-width: 768px)');

    /**
     * define variable
     */
    const items: Crumb[] = [
        { href: '#', label: 'Home' },
        { href: '#', label: 'Documentation' },
        { href: '#', label: 'Build Your Application' },
        { href: '#', label: 'Data Fetching' },
        { label: 'Caching and Revalidating' },
    ];

    const ITEMS_TO_DISPLAY = 3;

    let open = $state(false);
</script>

<Breadcrumb>
    <BreadcrumbList>
        <BreadcrumbItem>
            <BreadcrumbLink href={items[0].href ?? '/'}>{items[0].label}</BreadcrumbLink>
        </BreadcrumbItem>
        <BreadcrumbSeparator />
        {#if items.length > ITEMS_TO_DISPLAY}
            <BreadcrumbItem>
                {#if isDesktop.matches}
                    <DropdownMenu bind:open>
                        <DropdownMenuTrigger class="flex items-center gap-1" aria-label="Toggle menu">
                            <BreadcrumbEllipsis class="size-4" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start">
                            {#each items.slice(1, -2) as item (item.label)}
                                <DropdownMenuItem>
                                    <a href={item.href ? item.href : '#'}>{item.label}</a>
                                </DropdownMenuItem>
                            {/each}
                        </DropdownMenuContent>
                    </DropdownMenu>
                {:else}
                    <Drawer bind:open>
                        <DrawerTrigger aria-label="Toggle Menu">
                            <BreadcrumbEllipsis class="h-4 w-4" />
                        </DrawerTrigger>
                        <DrawerContent>
                            <DrawerHeader>
                                <DrawerTitle>Navigate to</DrawerTitle>
                                <DrawerDescription>Select a page to navigate to.</DrawerDescription>
                            </DrawerHeader>
                            <div class="grid gap-1 px-4">
                                {#each items.slice(1, -2) as item (item.label)}
                                    <a href={item.href ? item.href : '#'} class="py-1 text-sm">{item.label}</a>
                                {/each}
                            </div>
                            <DrawerFooter class="pt-4">
                                <DrawerClose>
                                    {#snippet child({ props })}
                                        <Button variant="outline" {...props}>Close</Button>
                                    {/snippet}
                                </DrawerClose>
                            </DrawerFooter>
                        </DrawerContent>
                    </Drawer>
                {/if}
            </BreadcrumbItem>
            <BreadcrumbSeparator />
        {/if}
        {#each items.slice(-ITEMS_TO_DISPLAY + 1) as item (item.label)}
            <BreadcrumbItem>
                {#if item.href}
                    <BreadcrumbLink href={item.href} class="max-w-20 truncate md:max-w-none">{item.label}</BreadcrumbLink>
                    <BreadcrumbSeparator />
                {:else}
                    <BreadcrumbPage class="max-w-20 truncate md:max-w-none">{item.label}</BreadcrumbPage>
                {/if}
            </BreadcrumbItem>
        {/each}
    </BreadcrumbList>
</Breadcrumb>
