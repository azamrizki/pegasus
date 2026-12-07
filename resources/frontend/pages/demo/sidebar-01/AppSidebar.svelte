<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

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
    <SidebarContent>
        <!-- We create a SidebarGroup for each parent. -->
        {#each data.navMain as group (group.title)}
            <SidebarGroup>
                <SidebarGroupLabel>{group.title}</SidebarGroupLabel>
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
            </SidebarGroup>
        {/each}
    </SidebarContent>
    <SidebarRail />
</Sidebar>
