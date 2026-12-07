<script lang="ts">
    /**
     * define import
     */
    import type { NavMainItem } from './data';

    import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/frontend/components/ui/collapsible';
    import { Icon } from '@/frontend/components/ui/icon';
    import {
        SidebarGroup,
        SidebarGroupLabel,
        SidebarMenu,
        SidebarMenuItem,
        SidebarMenuButton,
        SidebarMenuSub,
        SidebarMenuSubButton,
        SidebarMenuSubItem,
    } from '@/frontend/components/ui/sidebar';


    /**
     * define types
     */
    interface Props {
        items: NavMainItem[];
    }

    /**
     * define props
     */
    let { items }: Props = $props();
</script>

<SidebarGroup>
    <SidebarGroupLabel>Platform</SidebarGroupLabel>
    <SidebarMenu>
        {#each items as item (item.title)}
            <Collapsible defaultOpen={item.isActive} class="group/collapsible">
                {#snippet child({ props })}
                    <SidebarMenuItem {...props}>
                        <CollapsibleTrigger>
                            {#snippet child({ props })}
                                <SidebarMenuButton {...props} tooltip={item.title}>
                                    {#if item.icon}
                                        <Icon name={item.icon} />
                                    {/if}
                                    <span>{item.title}</span>
                                    <Icon name="chevron-right" class="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                                </SidebarMenuButton>
                            {/snippet}
                        </CollapsibleTrigger>
                        <CollapsibleContent>
                            <SidebarMenuSub>
                                {#each item.items ?? [] as subItem (subItem.title)}
                                    <SidebarMenuSubItem>
                                        <SidebarMenuSubButton>
                                            {#snippet child({ props })}
                                                <a href={subItem.url} {...props}>
                                                    <span>{subItem.title}</span>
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
