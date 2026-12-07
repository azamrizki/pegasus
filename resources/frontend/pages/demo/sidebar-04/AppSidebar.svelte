<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';
    import {
        Sidebar,
        SidebarContent,
        SidebarGroup,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        SidebarMenuSub,
        SidebarMenuSubButton,
        SidebarMenuSubItem,
    } from '@/frontend/components/ui/sidebar';

    import { data } from './data';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();
</script>

<Sidebar variant="floating" {...rest}>
    <SidebarHeader>
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg">
                    {#snippet child({ props })}
                        <!-- svelte-ignore a11y_invalid_attribute -->
                        <a href="#" {...props}>
                            <div class="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                                <Icon name="gallery-vertical-end" class="size-4" />
                            </div>
                            <div class="flex flex-col gap-0.5 leading-none">
                                <span class="font-medium">Documentation</span>
                                <span class="">v1.0.0</span>
                            </div>
                        </a>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>
    <SidebarContent>
        <SidebarGroup>
            <SidebarMenu class="gap-2">
                {#each data.navMain as item (item.title)}
                    <SidebarMenuItem>
                        <SidebarMenuButton class="font-medium">
                            {#snippet child({ props })}
                                <a href={item.url} {...props}>
                                    {item.title}
                                </a>
                            {/snippet}
                        </SidebarMenuButton>
                        {#if item.items?.length}
                            <SidebarMenuSub class="ml-0 border-l-0 px-1.5">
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
        </SidebarGroup>
    </SidebarContent>
</Sidebar>
