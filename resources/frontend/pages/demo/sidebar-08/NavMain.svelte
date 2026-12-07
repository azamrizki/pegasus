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
        SidebarMenuAction,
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
            <Collapsible defaultOpen={item.isActive}>
                {#snippet child({ props })}
                    <SidebarMenuItem {...props}>
                        <SidebarMenuButton tooltip={item.title}>
                            {#snippet child({ props })}
                                <a href={item.url} {...props}>
                                    <Icon name={item.icon} />
                                    <span>{item.title}</span>
                                </a>
                            {/snippet}
                        </SidebarMenuButton>
                        {#if item.items?.length}
                            <CollapsibleTrigger>
                                {#snippet child({ props })}
                                    <SidebarMenuAction {...props} class="data-[state=open]:rotate-90">
                                        <Icon name="chevron-right" />
                                        <span class="sr-only">Toggle</span>
                                    </SidebarMenuAction>
                                {/snippet}
                            </CollapsibleTrigger>
                            <CollapsibleContent>
                                <SidebarMenuSub>
                                    {#each item.items as subItem (subItem.title)}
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
                        {/if}
                    </SidebarMenuItem>
                {/snippet}
            </Collapsible>
        {/each}
    </SidebarMenu>
</SidebarGroup>
