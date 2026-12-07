<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { ClassValue } from 'svelte/elements';

    import {
        Sidebar,
        SidebarContent,
        SidebarGroup,
        SidebarGroupContent,
        SidebarGroupLabel,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        SidebarMenuSub,
        SidebarMenuSubButton,
        SidebarMenuSubItem,
        SidebarRail,
    } from '@/frontend/components/ui/sidebar';

    import { data } from './data';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();
</script>

<Sidebar {...rest}>
    <SidebarContent>
        <SidebarGroup>
            <SidebarGroupLabel>Table of Contents</SidebarGroupLabel>
            <SidebarGroupContent>
                <SidebarMenu>
                    {#each data.navMain as item (item.title)}
                        <SidebarMenuItem>
                            <SidebarMenuButton>
                                {#snippet child({ props })}
                                    <a href={item.url} {...props} class={[props.class as ClassValue, 'font-medium']}>
                                        {item.title}
                                    </a>
                                {/snippet}
                            </SidebarMenuButton>
                            {#if item.items?.length}
                                <SidebarMenuSub>
                                    {#each item.items as subItem (subItem.title)}
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton isActive={subItem.isActive}>
                                                {#snippet child({ props })}
                                                    <a href={subItem.url} {...props}>{subItem.title}</a>
                                                {/snippet}
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                    {/each}
                                </SidebarMenuSub>
                            {/if}
                        </SidebarMenuItem>
                    {/each}
                </SidebarMenu>
            </SidebarGroupContent>
        </SidebarGroup>
    </SidebarContent>
    <SidebarRail />
</Sidebar>
