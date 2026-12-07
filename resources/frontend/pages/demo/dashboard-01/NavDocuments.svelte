<script lang="ts">
    /**
     * define import
     */
    import type { DocumentItem } from './data';

    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuAction, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        items: DocumentItem[];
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

<SidebarGroup class="group-data-[collapsible=icon]:hidden">
    <SidebarGroupLabel>Documents</SidebarGroupLabel>
    <SidebarMenu>
        {#each items as item (item.name)}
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
                            <SidebarMenuAction {...props} showOnHover class="rounded-sm data-[state=open]:bg-accent">
                                <Icon name="tabler:dots" />
                                <span class="sr-only">More</span>
                            </SidebarMenuAction>
                        {/snippet}
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="w-24 rounded-lg" side={sidebar.isMobile ? 'bottom' : 'right'} align={sidebar.isMobile ? 'end' : 'start'}>
                        <DropdownMenuItem>
                            <Icon name="tabler:folder" />
                            <span>Open</span>
                        </DropdownMenuItem>
                        <DropdownMenuItem>
                            <Icon name="tabler:share-3" />
                            <span>Share</span>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem variant="destructive">
                            <Icon name="tabler:trash" />
                            <span>Delete</span>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        {/each}
        <SidebarMenuItem>
            <SidebarMenuButton class="text-sidebar-foreground/70">
                <Icon name="tabler:dots" class="text-sidebar-foreground/70" />
                <span>More</span>
            </SidebarMenuButton>
        </SidebarMenuItem>
    </SidebarMenu>
</SidebarGroup>
