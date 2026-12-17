<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { MenuItem } from '@/frontend/types';

    import { Link, page } from '@inertiajs/svelte';
    import { useModuleMenu } from '@/frontend/composables/useModuleMenu.svelte';
    import { toIconName } from '@/frontend/utils/icon';

    import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/frontend/components/ui/collapsible';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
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
        SidebarMenuSkeleton,
        SidebarMenuSub,
        SidebarMenuSubButton,
        SidebarMenuSubItem,
        SidebarRail,
        useSidebar,
    } from '@/frontend/components/ui/sidebar';
    import NavUser from '@/frontend/layouts/parts/NavUser.svelte';
    import SidebarClock from '@/frontend/layouts/parts/SidebarClock.svelte';

    /**
     * define types
     */
    interface Props {
        appName: string;
    }

    /**
     * define props
     */
    let { appName }: Props = $props();

    /**
     * define initialization
     */
    const menu = useModuleMenu();

    /**
     * define injection
     */
    const sidebar = useSidebar();

    /**
     * define variable
     *
     * Parents open as a flyout menu while the sidebar is collapsed to icons on desktop, where their sub list
     * has no room; the flyout shows the parent's icon in its title and each sub module with its own icon. Variant, folding and side come from `config/ui.php` (shared `ui.sidebar`).
     */
    const path = $derived(page.url.split(/[?#]/)[0]);
    const config = $derived(page.props.ui.sidebar);
    const version = $derived(page.props.app?.version);
    const flyout = $derived(sidebar.state === 'collapsed' && !sidebar.isMobile);
    const skeletonRows = ['a', 'b', 'c', 'd', 'e'];

    /**
     * whether a menu URL is the current page or one of its sub pages (`/module` never matches `/module-group`)
     */
    function isActive(href: string | null): boolean {
        if (!href) return false;
        if (href === '/') return path === '/';
        return path === href || path.startsWith(`${href}/`);
    }

    /**
     * whether a parent holds the current page
     */
    function hasActiveChild(item: MenuItem): boolean {
        return item.children.some((child) => isActive(child.href) || hasActiveChild(child));
    }

    /**
     * close the mobile sheet once a link is followed
     */
    function navigate() {
        sidebar.setOpenMobile(false);
    }

    /**
     * the props a button or menu item hands its link, with the sheet closing after their own click handler
     */
    function linkProps(props: Record<string, unknown>): Record<string, unknown> {
        const onclick = props.onclick as ((event: MouseEvent) => void) | undefined;
        return {
            ...props,
            onclick: (event: MouseEvent) => {
                onclick?.(event);
                navigate();
            },
        };
    }
</script>

{#snippet entry(item: MenuItem, props: Record<string, unknown>, content: Snippet)}
    {#if item.external}
        <a href={item.href} target="_blank" rel="noopener noreferrer" {...linkProps(props)}>{@render content()}</a>
    {:else}
        <Link href={item.href ?? '#'} {...linkProps(props)}>{@render content()}</Link>
    {/if}
{/snippet}

<Sidebar variant={config.variant} collapsible={config.collapsible} side={config.side}>
    <SidebarHeader class="app-sidebar-header">
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" tooltip={appName}>
                    {#snippet child({ props })}
                        <Link href="/" {...linkProps(props)}>
                            <div class="app-sidebar-logo">
                                <Icon name="layers" class="size-4" />
                            </div>
                            <div class="app-sidebar-brand">
                                <span class="app-sidebar-brand-name">{appName}</span>
                                {#if version}
                                    <span class="app-sidebar-brand-version">v{version}</span>
                                {/if}
                            </div>
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
        {#if menu.loading}
            <SidebarGroup>
                <SidebarMenu>
                    {#each skeletonRows as row (row)}
                        <SidebarMenuItem>
                            <SidebarMenuSkeleton showIcon />
                        </SidebarMenuItem>
                    {/each}
                </SidebarMenu>
            </SidebarGroup>
        {/if}

        {#each menu.groups as group (group.alias)}
            <SidebarGroup>
                <SidebarGroupLabel>{group.label}</SidebarGroupLabel>
                <SidebarMenu>
                    {#each group.items as item (item.id)}
                        {#if !item.children.length}
                            <SidebarMenuItem>
                                <SidebarMenuButton tooltip={item.label} isActive={!item.external && isActive(item.href)}>
                                    {#snippet child({ props })}
                                        {#snippet content()}
                                            <Icon name={toIconName(item.icon)} />
                                            <span>{item.label}</span>
                                            {#if item.external}
                                                <Icon name="tabler:external-link" class="app-sidebar-external" />
                                            {/if}
                                        {/snippet}
                                        {@render entry(item, props, content)}
                                    {/snippet}
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        {:else if flyout}
                            <SidebarMenuItem>
                                <DropdownMenu>
                                    <DropdownMenuTrigger>
                                        {#snippet child({ props })}
                                            <SidebarMenuButton {...props} tooltip={item.label} isActive={hasActiveChild(item)}>
                                                <Icon name={toIconName(item.icon)} />
                                                <span>{item.label}</span>
                                            </SidebarMenuButton>
                                        {/snippet}
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent side="right" align="start" class="app-sidebar-flyout">
                                        <DropdownMenuLabel class="app-sidebar-flyout-label">
                                            <Icon name={toIconName(item.icon)} />
                                            {item.label}
                                        </DropdownMenuLabel>
                                        <DropdownMenuSeparator />
                                        {#each item.children as sub (sub.id)}
                                            <DropdownMenuItem data-active={!sub.external && isActive(sub.href)}>
                                                {#snippet child({ props })}
                                                    {#snippet content()}
                                                        <Icon name={toIconName(sub.icon)} />
                                                        <span>{sub.label}</span>
                                                        {#if sub.external}
                                                            <Icon name="tabler:external-link" class="app-sidebar-external" />
                                                        {/if}
                                                    {/snippet}
                                                    {@render entry(sub, props, content)}
                                                {/snippet}
                                            </DropdownMenuItem>
                                        {/each}
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </SidebarMenuItem>
                        {:else}
                            <Collapsible class="group/collapsible" defaultOpen={hasActiveChild(item)}>
                                {#snippet child({ props })}
                                    <SidebarMenuItem {...props}>
                                        <CollapsibleTrigger>
                                            {#snippet child({ props })}
                                                <SidebarMenuButton {...props} tooltip={item.label}>
                                                    <Icon name={toIconName(item.icon)} />
                                                    <span>{item.label}</span>
                                                    <Icon name="chevron-right" class="app-sidebar-chevron" />
                                                </SidebarMenuButton>
                                            {/snippet}
                                        </CollapsibleTrigger>
                                        <CollapsibleContent>
                                            <SidebarMenuSub>
                                                {#each item.children as sub (sub.id)}
                                                    <SidebarMenuSubItem>
                                                        <SidebarMenuSubButton isActive={!sub.external && isActive(sub.href)}>
                                                            {#snippet child({ props })}
                                                                {#snippet content()}
                                                                    <span>{sub.label}</span>
                                                                {/snippet}
                                                                {@render entry(sub, props, content)}
                                                            {/snippet}
                                                        </SidebarMenuSubButton>
                                                    </SidebarMenuSubItem>
                                                {/each}
                                            </SidebarMenuSub>
                                        </CollapsibleContent>
                                    </SidebarMenuItem>
                                {/snippet}
                            </Collapsible>
                        {/if}
                    {/each}
                </SidebarMenu>
            </SidebarGroup>
        {/each}
    </SidebarContent>

    <SidebarFooter>
        <SidebarClock />
        <NavUser />
    </SidebarFooter>
    {#if config.collapsible !== 'none'}
        <SidebarRail />
    {/if}
</Sidebar>
