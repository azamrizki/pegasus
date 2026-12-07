<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';

    import { blockExamples, demoGroups } from '@/frontend/components/demo/registry';
    import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/frontend/components/ui/collapsible';
    import { Icon } from '@/frontend/components/ui/icon';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarGroup,
        SidebarGroupLabel,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        SidebarMenuSub,
        SidebarMenuSubButton,
        SidebarMenuSubItem,
        SidebarRail,
        useSidebar,
    } from '@/frontend/components/ui/sidebar';

    import NavUser from './NavUser.svelte';

    /**
     * define types
     */
    interface NavItem {
        title: string;
        href: string;
        icon: IconName;
    }

    interface PageKind {
        title: string;
        icon: IconName;
        prefix: string;
    }

    interface PageGroup {
        title: string;
        icon: IconName;
        ids: string[];
    }

    interface Props {
        appName: string;
    }

    /**
     * define props
     */
    let { appName }: Props = $props();

    /**
     * define injection
     */
    const sidebar = useSidebar();

    /**
     * define variable
     *
     * Dashboard is the app's own page at /. The demo entries jump to the sections of the demo dashboard
     * at /demo and to each component's block in its gallery. The page entries open the full-page blocks
     * in pages/demo on their own, grouped by kind.
     */
    const demo: NavItem[] = [
        { title: 'Overview', href: '/demo#overview', icon: 'layout-dashboard' },
        { title: 'Analytics', href: '/demo#analytics', icon: 'chart-column' },
        { title: 'Customers', href: '/demo#customers', icon: 'users' },
        { title: 'Settings', href: '/demo#settings', icon: 'settings' },
    ];

    const blockIds = blockExamples.map((block) => block.id);

    const pageKinds: PageKind[] = [
        { title: 'Dashboard', icon: 'app-window', prefix: 'dashboard-' },
        { title: 'Login', icon: 'lock', prefix: 'login-' },
        { title: 'Signup', icon: 'user', prefix: 'signup-' },
        { title: 'Sidebar', icon: 'panel-left', prefix: 'sidebar-' },
        { title: 'Charts', icon: 'chart-pie', prefix: 'chart-' },
    ];

    const pageGroups: PageGroup[] = pageKinds.map(({ prefix, ...kind }) => ({
        ...kind,
        ids: blockIds.filter((id) => id.startsWith(prefix)),
    }));

    const user = { name: 'shadcn', email: 'm@example.com', avatar: 'https://github.com/shadcn.png' };

    /**
     * close the mobile sheet once a link is followed, so the section it jumps to is visible
     */
    function navigate() {
        sidebar.setOpenMobile(false);
    }
</script>

<Sidebar collapsible="icon">
    <SidebarHeader class="app-sidebar-header">
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" tooltip={appName}>
                    {#snippet child({ props })}
                        <a href="/" {...props} onclick={navigate}>
                            <div class="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                                <Icon name="layers" class="size-4" />
                            </div>
                            <div class="grid flex-1 text-left text-sm leading-tight">
                                <span class="truncate font-medium">{appName}</span>
                                <span class="truncate text-xs">Svelte 5 · new-york-v4</span>
                            </div>
                        </a>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
        <SidebarGroup>
            <SidebarGroupLabel>Platform</SidebarGroupLabel>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton tooltip="Dashboard">
                        {#snippet child({ props })}
                            <a href="/" {...props} onclick={navigate}>
                                <Icon name="house" />
                                <span>Dashboard</span>
                            </a>
                        {/snippet}
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroup>

        <SidebarGroup>
            <SidebarGroupLabel>Demo</SidebarGroupLabel>
            <SidebarMenu>
                {#each demo as item (item.href)}
                    <SidebarMenuItem>
                        <SidebarMenuButton tooltip={item.title}>
                            {#snippet child({ props })}
                                <a href={item.href} {...props} onclick={navigate}>
                                    <Icon name={item.icon} />
                                    <span>{item.title}</span>
                                </a>
                            {/snippet}
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                {/each}

                <Collapsible class="group/collapsible">
                    {#snippet child({ props })}
                        <SidebarMenuItem {...props}>
                            <CollapsibleTrigger>
                                {#snippet child({ props })}
                                    <SidebarMenuButton {...props} tooltip="Components">
                                        <Icon name="component" />
                                        <span>Components</span>
                                        <Icon name="chevron-right" class="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                                    </SidebarMenuButton>
                                {/snippet}
                            </CollapsibleTrigger>
                            <CollapsibleContent>
                                <SidebarMenuSub>
                                    {#each demoGroups as group (group.name)}
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton>
                                                {#snippet child({ props })}
                                                    <a href="/demo#component-{group.name}" {...props} onclick={navigate}>
                                                        <span class="capitalize">{group.name.replaceAll('-', ' ')}</span>
                                                    </a>
                                                {/snippet}
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                    {/each}
                                </SidebarMenuSub>
                            </CollapsibleContent>
                        </SidebarMenuItem>
                    {/snippet}
                </Collapsible>
            </SidebarMenu>
        </SidebarGroup>

        <SidebarGroup>
            <SidebarGroupLabel>Pages</SidebarGroupLabel>
            <SidebarMenu>
                {#each pageGroups as group (group.title)}
                    <Collapsible class="group/collapsible">
                        {#snippet child({ props })}
                            <SidebarMenuItem {...props}>
                                <CollapsibleTrigger>
                                    {#snippet child({ props })}
                                        <SidebarMenuButton {...props} tooltip={group.title}>
                                            <Icon name={group.icon} />
                                            <span>{group.title}</span>
                                            <Icon name="chevron-right" class="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                                        </SidebarMenuButton>
                                    {/snippet}
                                </CollapsibleTrigger>
                                <CollapsibleContent>
                                    <SidebarMenuSub>
                                        {#each group.ids as id (id)}
                                            <SidebarMenuSubItem>
                                                <SidebarMenuSubButton>
                                                    {#snippet child({ props })}
                                                        <a href="/components?example={id}" {...props} onclick={navigate}>
                                                            <span class="capitalize">{id.replaceAll('-', ' ')}</span>
                                                        </a>
                                                    {/snippet}
                                                </SidebarMenuSubButton>
                                            </SidebarMenuSubItem>
                                        {/each}
                                    </SidebarMenuSub>
                                </CollapsibleContent>
                            </SidebarMenuItem>
                        {/snippet}
                    </Collapsible>
                {/each}
            </SidebarMenu>
        </SidebarGroup>
    </SidebarContent>

    <SidebarFooter>
        <NavUser {user} />
    </SidebarFooter>
    <SidebarRail />
</Sidebar>
