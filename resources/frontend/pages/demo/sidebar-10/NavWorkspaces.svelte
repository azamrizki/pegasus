<script lang="ts">
    /**
     * define import
     */
    import type { Workspace } from './data';

    import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/frontend/components/ui/collapsible';
    import { Icon } from '@/frontend/components/ui/icon';
    import {
        SidebarGroup,
        SidebarGroupContent,
        SidebarGroupLabel,
        SidebarMenu,
        SidebarMenuAction,
        SidebarMenuButton,
        SidebarMenuItem,
        SidebarMenuSub,
        SidebarMenuSubButton,
        SidebarMenuSubItem,
    } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        workspaces: Workspace[];
    }

    /**
     * define props
     */
    let { workspaces }: Props = $props();
</script>

<SidebarGroup>
    <SidebarGroupLabel>Workspaces</SidebarGroupLabel>
    <SidebarGroupContent>
        <SidebarMenu>
            {#each workspaces as workspace (workspace.name)}
                <Collapsible>
                    <SidebarMenuItem>
                        <SidebarMenuButton>
                            {#snippet child({ props })}
                                <!-- svelte-ignore a11y_invalid_attribute -->
                                <a href="#" {...props}>
                                    <span>{workspace.emoji}</span>
                                    <span>{workspace.name}</span>
                                </a>
                            {/snippet}
                        </SidebarMenuButton>
                        <CollapsibleTrigger>
                            {#snippet child({ props })}
                                <SidebarMenuAction {...props} class="left-2 bg-sidebar-accent text-sidebar-accent-foreground data-[state=open]:rotate-90" showOnHover>
                                    <Icon name="chevron-right" />
                                </SidebarMenuAction>
                            {/snippet}
                        </CollapsibleTrigger>
                        <SidebarMenuAction showOnHover>
                            <Icon name="plus" />
                        </SidebarMenuAction>
                        <CollapsibleContent>
                            <SidebarMenuSub>
                                {#each workspace.pages as page (page.name)}
                                    <SidebarMenuSubItem>
                                        <SidebarMenuSubButton>
                                            {#snippet child({ props })}
                                                <!-- svelte-ignore a11y_invalid_attribute -->
                                                <a href="#" {...props}>
                                                    <span>{page.emoji}</span>
                                                    <span>{page.name}</span>
                                                </a>
                                            {/snippet}
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                {/each}
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </SidebarMenuItem>
                </Collapsible>
            {/each}
            <SidebarMenuItem>
                <SidebarMenuButton class="text-sidebar-foreground/70">
                    <Icon name="ellipsis" />
                    <span>More</span>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroupContent>
</SidebarGroup>
