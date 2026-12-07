<script lang="ts">
    /**
     * define import
     */
    import type { Project } from './data';

    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuAction, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        projects: Project[];
    }

    /**
     * define props
     */
    let { projects }: Props = $props();

    /**
     * define injection
     */
    const sidebar = useSidebar();
</script>

<SidebarGroup class="group-data-[collapsible=icon]:hidden">
    <SidebarGroupLabel>Projects</SidebarGroupLabel>
    <SidebarMenu>
        {#each projects as item (item.name)}
            <SidebarMenuItem>
                <SidebarMenuButton>
                    {#snippet child({ props })}
                        <a href={item.url} {...props}>
                            <Icon name={item.icon} />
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
                    <DropdownMenuContent class="w-48 rounded-lg" side={sidebar.isMobile ? 'bottom' : 'right'} align={sidebar.isMobile ? 'end' : 'start'}>
                        <DropdownMenuItem>
                            <Icon name="folder" class="text-muted-foreground" />
                            <span>View Project</span>
                        </DropdownMenuItem>
                        <DropdownMenuItem>
                            <Icon name="forward" class="text-muted-foreground" />
                            <span>Share Project</span>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem>
                            <Icon name="trash-2" class="text-muted-foreground" />
                            <span>Delete Project</span>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        {/each}
        <SidebarMenuItem>
            <SidebarMenuButton class="text-sidebar-foreground/70">
                <Icon name="ellipsis" class="text-sidebar-foreground/70" />
                <span>More</span>
            </SidebarMenuButton>
        </SidebarMenuItem>
    </SidebarMenu>
</SidebarGroup>
