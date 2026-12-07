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
        SidebarGroupContent,
        SidebarGroupLabel,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        SidebarRail,
    } from '@/frontend/components/ui/sidebar';

    import { data } from './data';
    import SearchForm from './SearchForm.svelte';
    import VersionSwitcher from './VersionSwitcher.svelte';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();
</script>

<Sidebar {...rest}>
    <SidebarHeader>
        <VersionSwitcher versions={data.versions} defaultVersion={data.versions[0]} />
        <SearchForm />
    </SidebarHeader>
    <SidebarContent class="gap-0">
        <!-- We create a collapsible SidebarGroup for each parent. -->
        {#each data.navMain as group (group.title)}
            <Collapsible title={group.title} defaultOpen class="group/collapsible">
                <SidebarGroup>
                    <SidebarGroupLabel class="group/label text-sm text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground">
                        {#snippet child({ props })}
                            <CollapsibleTrigger {...props}>
                                {group.title}{' '}
                                <Icon name="chevron-right" class="ml-auto transition-transform group-data-[state=open]/collapsible:rotate-90" />
                            </CollapsibleTrigger>
                        {/snippet}
                    </SidebarGroupLabel>
                    <CollapsibleContent>
                        <SidebarGroupContent>
                            <SidebarMenu>
                                {#each group.items as item (item.title)}
                                    <SidebarMenuItem>
                                        <SidebarMenuButton isActive={item.isActive}>
                                            {#snippet child({ props })}
                                                <a href={item.url} {...props}>{item.title}</a>
                                            {/snippet}
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                {/each}
                            </SidebarMenu>
                        </SidebarGroupContent>
                    </CollapsibleContent>
                </SidebarGroup>
            </Collapsible>
        {/each}
    </SidebarContent>
    <SidebarRail />
</Sidebar>
