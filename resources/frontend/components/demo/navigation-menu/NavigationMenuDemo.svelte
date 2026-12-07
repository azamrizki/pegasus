<script lang="ts">
    /**
     * define import
     */
    import { MediaQuery } from 'svelte/reactivity';
    import { Icon } from '@/frontend/components/ui/icon';
    import {
        NavigationMenu,
        NavigationMenuContent,
        NavigationMenuItem,
        NavigationMenuLink,
        NavigationMenuList,
        NavigationMenuTrigger,
        navigationMenuTriggerStyle,
    } from '@/frontend/components/ui/navigation-menu';

    /**
     * define variable
     *
     * shadcn's useIsMobile(): the shared viewport only below the md breakpoint.
     */
    const isMobile = new MediaQuery('max-width: 767px', false);

    const components: { title: string; href: string; description: string }[] = [
        {
            title: 'Alert Dialog',
            href: '/docs/primitives/alert-dialog',
            description: 'A modal dialog that interrupts the user with important content and expects a response.',
        },
        {
            title: 'Hover Card',
            href: '/docs/primitives/hover-card',
            description: 'For sighted users to preview content available behind a link.',
        },
        {
            title: 'Progress',
            href: '/docs/primitives/progress',
            description:
                'Displays an indicator showing the completion progress of a task, typically displayed as a progress bar.',
        },
        {
            title: 'Scroll-area',
            href: '/docs/primitives/scroll-area',
            description: 'Visually or semantically separates content.',
        },
        {
            title: 'Tabs',
            href: '/docs/primitives/tabs',
            description: 'A set of layered sections of content—known as tab panels—that are displayed one at a time.',
        },
        {
            title: 'Tooltip',
            href: '/docs/primitives/tooltip',
            description:
                'A popup that displays information related to an element when the element receives keyboard focus or the mouse hovers over it.',
        },
    ];
</script>

{#snippet listItem(title: string, href: string, description: string)}
    <li>
        <NavigationMenuLink {href}>
            <div class="text-sm leading-none font-medium">{title}</div>
            <p class="line-clamp-2 text-sm leading-snug text-muted-foreground">{description}</p>
        </NavigationMenuLink>
    </li>
{/snippet}

<NavigationMenu viewport={isMobile.current}>
    <NavigationMenuList class="flex-wrap">
        <NavigationMenuItem>
            <NavigationMenuTrigger>Home</NavigationMenuTrigger>
            <NavigationMenuContent>
                <ul class="grid gap-2 md:w-[400px] lg:w-[500px] lg:grid-cols-[.75fr_1fr]">
                    <li class="row-span-3">
                        <NavigationMenuLink
                            class="flex h-full w-full flex-col justify-end rounded-md bg-linear-to-b from-muted/50 to-muted p-4 no-underline outline-hidden transition-all duration-200 select-none focus:shadow-md md:p-6"
                            href="/"
                        >
                            <div class="mb-2 text-lg font-medium sm:mt-4">shadcn/ui</div>
                            <p class="text-sm leading-tight text-muted-foreground">
                                Beautifully designed components built with Tailwind CSS.
                            </p>
                        </NavigationMenuLink>
                    </li>
                    {@render listItem('Introduction', '/docs', 'Re-usable components built using Radix UI and Tailwind CSS.')}
                    {@render listItem('Installation', '/docs/installation', 'How to install dependencies and structure your app.')}
                    {@render listItem('Typography', '/docs/primitives/typography', 'Styles for headings, paragraphs, lists...etc')}
                </ul>
            </NavigationMenuContent>
        </NavigationMenuItem>
        <NavigationMenuItem>
            <NavigationMenuTrigger>Components</NavigationMenuTrigger>
            <NavigationMenuContent>
                <ul class="grid gap-2 sm:w-[400px] md:w-[500px] md:grid-cols-2 lg:w-[600px]">
                    {#each components as component (component.title)}
                        {@render listItem(component.title, component.href, component.description)}
                    {/each}
                </ul>
            </NavigationMenuContent>
        </NavigationMenuItem>
        <NavigationMenuItem>
            <NavigationMenuLink class={navigationMenuTriggerStyle()} href="/docs">Docs</NavigationMenuLink>
        </NavigationMenuItem>
        <NavigationMenuItem class="hidden md:block">
            <NavigationMenuTrigger>List</NavigationMenuTrigger>
            <NavigationMenuContent>
                <ul class="grid w-[300px] gap-4">
                    <li>
                        <NavigationMenuLink href="#">
                            <div class="font-medium">Components</div>
                            <div class="text-muted-foreground">Browse all components in the library.</div>
                        </NavigationMenuLink>
                        <NavigationMenuLink href="#">
                            <div class="font-medium">Documentation</div>
                            <div class="text-muted-foreground">Learn how to use the library.</div>
                        </NavigationMenuLink>
                        <NavigationMenuLink href="#">
                            <div class="font-medium">Blog</div>
                            <div class="text-muted-foreground">Read our latest blog posts.</div>
                        </NavigationMenuLink>
                    </li>
                </ul>
            </NavigationMenuContent>
        </NavigationMenuItem>
        <NavigationMenuItem class="hidden md:block">
            <NavigationMenuTrigger>Simple</NavigationMenuTrigger>
            <NavigationMenuContent>
                <ul class="grid w-[200px] gap-4">
                    <li>
                        <NavigationMenuLink href="#">Components</NavigationMenuLink>
                        <NavigationMenuLink href="#">Documentation</NavigationMenuLink>
                        <NavigationMenuLink href="#">Blocks</NavigationMenuLink>
                    </li>
                </ul>
            </NavigationMenuContent>
        </NavigationMenuItem>
        <NavigationMenuItem class="hidden md:block">
            <NavigationMenuTrigger>With Icon</NavigationMenuTrigger>
            <NavigationMenuContent>
                <ul class="grid w-[200px] gap-4">
                    <li>
                        <NavigationMenuLink href="#" class="flex-row items-center gap-2">
                            <Icon name="circle-question-mark" />
                            Backlog
                        </NavigationMenuLink>
                        <NavigationMenuLink href="#" class="flex-row items-center gap-2">
                            <Icon name="circle" />
                            To Do
                        </NavigationMenuLink>
                        <NavigationMenuLink href="#" class="flex-row items-center gap-2">
                            <Icon name="circle-check" />
                            Done
                        </NavigationMenuLink>
                    </li>
                </ul>
            </NavigationMenuContent>
        </NavigationMenuItem>
    </NavigationMenuList>
</NavigationMenu>
