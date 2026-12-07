<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/frontend/components/ui/collapsible';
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
        SidebarRail,
    } from '@/frontend/components/ui/sidebar';

    import { data } from './data';
    import SearchForm from './SearchForm.svelte';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();
</script>

<Sidebar {...rest}>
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
        <SearchForm />
    </SidebarHeader>
    <SidebarContent>
        <SidebarGroup>
            <SidebarMenu>
                {#each data.navMain as item, index (item.title)}
                    <Collapsible defaultOpen={index === 1} class="group/collapsible">
                        <SidebarMenuItem>
                            <CollapsibleTrigger>
                                {#snippet child({ props })}
                                    <SidebarMenuButton {...props}>
                                        {item.title}{' '}
                                        <Icon name="plus" class="ml-auto group-data-[state=open]/collapsible:hidden" />
                                        <Icon name="minus" class="ml-auto group-data-[state=closed]/collapsible:hidden" />
                                    </SidebarMenuButton>
                                {/snippet}
                            </CollapsibleTrigger>
                            {#if item.items?.length}
                                <CollapsibleContent>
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
                                </CollapsibleContent>
                            {/if}
                        </SidebarMenuItem>
                    </Collapsible>
                {/each}
            </SidebarMenu>
        </SidebarGroup>
    </SidebarContent>
    <SidebarRail />
</Sidebar>
