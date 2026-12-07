<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { Mail, NavItem } from './data';

    import { Icon } from '@/frontend/components/ui/icon';
    import { Label } from '@/frontend/components/ui/label';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarGroup,
        SidebarGroupContent,
        SidebarHeader,
        SidebarInput,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        useSidebar,
    } from '@/frontend/components/ui/sidebar';
    import { Switch } from '@/frontend/components/ui/switch';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    import { data } from './data';
    import NavUser from './NavUser.svelte';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();

    /**
     * define injection
     */
    const sidebar = useSidebar();

    /**
     * define variable
     *
     * As in shadcn, the active item lives in state (a real app would read it from the URL).
     */
    let activeItem = $state<NavItem>(data.navMain[0]);
    let mails = $state.raw<Mail[]>(data.mails);

    /**
     * select a folder, show a random handful of mails and open the sidebar
     */
    function selectItem(item: NavItem) {
        activeItem = item;
        const mail = [...data.mails].sort(() => Math.random() - 0.5);
        mails = mail.slice(0, Math.max(5, Math.floor(Math.random() * 10) + 1));
        sidebar.setOpen(true);
    }
</script>

<Sidebar collapsible="icon" class="overflow-hidden *:data-[sidebar=sidebar]:flex-row" {...rest}>
    <!-- This is the first sidebar -->
    <!-- We disable collapsible and adjust width to icon. -->
    <!-- This will make the sidebar appear as icons. -->
    <Sidebar collapsible="none" class="w-[calc(var(--sidebar-width-icon)+1px)]! border-r">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" class="md:h-8 md:p-0">
                        {#snippet child({ props })}
                            <!-- svelte-ignore a11y_invalid_attribute -->
                            <a href="#" {...props}>
                                <div class="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                                    <Icon name="command" class="size-4" />
                                </div>
                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-medium">Acme Inc</span>
                                    <span class="truncate text-xs">Enterprise</span>
                                </div>
                            </a>
                        {/snippet}
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>
        <SidebarContent>
            <SidebarGroup>
                <SidebarGroupContent class="px-1.5 md:px-0">
                    <SidebarMenu>
                        {#each data.navMain as item (item.title)}
                            <SidebarMenuItem>
                                <!--
                                    shadcn passes tooltip={{ children: item.title, hidden: false }}; SidebarMenuButton's
                                    `tooltip` object cannot carry the text, so the same Tooltip is built here.
                                -->
                                <Tooltip>
                                    <TooltipTrigger onclick={() => selectItem(item)}>
                                        {#snippet child({ props })}
                                            <SidebarMenuButton {...props} data-slot="sidebar-menu-button" isActive={activeItem?.title === item.title} class="px-2.5 md:px-2">
                                                <Icon name={item.icon} />
                                                <span>{item.title}</span>
                                            </SidebarMenuButton>
                                        {/snippet}
                                    </TooltipTrigger>
                                    <TooltipContent side="right" align="center">{item.title}</TooltipContent>
                                </Tooltip>
                            </SidebarMenuItem>
                        {/each}
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarContent>
        <SidebarFooter>
            <NavUser user={data.user} />
        </SidebarFooter>
    </Sidebar>

    <!-- This is the second sidebar -->
    <!-- We disable collapsible and let it fill remaining space -->
    <Sidebar collapsible="none" class="hidden flex-1 md:flex">
        <SidebarHeader class="gap-3.5 border-b p-4">
            <div class="flex w-full items-center justify-between">
                <div class="text-base font-medium text-foreground">
                    {activeItem?.title}
                </div>
                <Label class="flex items-center gap-2 text-sm">
                    <span>Unreads</span>
                    <Switch class="shadow-none" />
                </Label>
            </div>
            <SidebarInput placeholder="Type to search..." />
        </SidebarHeader>
        <SidebarContent>
            <SidebarGroup class="px-0">
                <SidebarGroupContent>
                    {#each mails as mail (mail.email)}
                        <!-- svelte-ignore a11y_invalid_attribute -->
                        <a
                            href="#"
                            class="flex flex-col items-start gap-2 border-b p-4 text-sm leading-tight whitespace-nowrap last:border-b-0 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                        >
                            <div class="flex w-full items-center gap-2">
                                <span>{mail.name}</span>{' '}
                                <span class="ml-auto text-xs">{mail.date}</span>
                            </div>
                            <span class="font-medium">{mail.subject}</span>
                            <span class="line-clamp-2 w-[260px] text-xs whitespace-break-spaces">{mail.teaser}</span>
                        </a>
                    {/each}
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarContent>
    </Sidebar>
</Sidebar>
