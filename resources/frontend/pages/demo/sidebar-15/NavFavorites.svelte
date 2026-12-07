<script lang="ts">
    /**
     * define import
     */
    import type { Favorite } from './data';

    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuAction, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        favorites: Favorite[];
    }

    /**
     * define props
     */
    let { favorites }: Props = $props();

    /**
     * define injection
     */
    const sidebar = useSidebar();
</script>

<SidebarGroup class="group-data-[collapsible=icon]:hidden">
    <SidebarGroupLabel>Favorites</SidebarGroupLabel>
    <SidebarMenu>
        {#each favorites as item (item.name)}
            <SidebarMenuItem>
                <SidebarMenuButton>
                    {#snippet child({ props })}
                        <a href={item.url} title={item.name} {...props}>
                            <span>{item.emoji}</span>
                            <span>{item.name}</span>
                        </a>
                    {/snippet}
                </SidebarMenuButton>
                <DropdownMenu>
                    <DropdownMenuTrigger>
                        {#snippet child({ props })}
                            <SidebarMenuAction {...props} showOnHover>
                                <Icon name="ellipsis" />
                                <span class="sr-only">More</span>
                            </SidebarMenuAction>
                        {/snippet}
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="w-56 rounded-lg" side={sidebar.isMobile ? 'bottom' : 'right'} align={sidebar.isMobile ? 'end' : 'start'}>
                        <DropdownMenuItem>
                            <Icon name="star-off" class="text-muted-foreground" />
                            <span>Remove from Favorites</span>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem>
                            <Icon name="link" class="text-muted-foreground" />
                            <span>Copy Link</span>
                        </DropdownMenuItem>
                        <DropdownMenuItem>
                            <Icon name="arrow-up-right" class="text-muted-foreground" />
                            <span>Open in New Tab</span>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem>
                            <Icon name="trash-2" class="text-muted-foreground" />
                            <span>Delete</span>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        {/each}
        <SidebarMenuItem>
            <SidebarMenuButton class="text-sidebar-foreground/70">
                <Icon name="ellipsis" />
                <span>More</span>
            </SidebarMenuButton>
        </SidebarMenuItem>
    </SidebarMenu>
</SidebarGroup>
