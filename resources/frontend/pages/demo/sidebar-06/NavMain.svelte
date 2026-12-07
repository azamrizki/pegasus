<script lang="ts">
    /**
     * define import
     */
    import type { NavGroup } from './data';

    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarGroup, SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        items: NavGroup[];
    }

    /**
     * define props
     */
    let { items }: Props = $props();

    /**
     * define injection
     */
    const sidebar = useSidebar();
</script>

<SidebarGroup>
    <SidebarMenu>
        {#each items as item (item.title)}
            <DropdownMenu>
                <SidebarMenuItem>
                    <DropdownMenuTrigger>
                        {#snippet child({ props })}
                            <SidebarMenuButton {...props} class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground">
                                {item.title} <Icon name="ellipsis" class="ml-auto" />
                            </SidebarMenuButton>
                        {/snippet}
                    </DropdownMenuTrigger>
                    {#if item.items?.length}
                        <DropdownMenuContent side={sidebar.isMobile ? 'bottom' : 'right'} align={sidebar.isMobile ? 'end' : 'start'} class="min-w-56 rounded-lg">
                            {#each item.items as subItem (subItem.title)}
                                <DropdownMenuItem>
                                    {#snippet child({ props })}
                                        <a href={subItem.url} {...props}>{subItem.title}</a>
                                    {/snippet}
                                </DropdownMenuItem>
                            {/each}
                        </DropdownMenuContent>
                    {/if}
                </SidebarMenuItem>
            </DropdownMenu>
        {/each}
    </SidebarMenu>
</SidebarGroup>
