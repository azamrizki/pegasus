<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';
    import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/frontend/components/ui/sidebar';

    import { data } from './data';
    import NavDocuments from './NavDocuments.svelte';
    import NavMain from './NavMain.svelte';
    import NavSecondary from './NavSecondary.svelte';
    import NavUser from './NavUser.svelte';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();
</script>

<Sidebar collapsible="offcanvas" {...rest}>
    <SidebarHeader>
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton class="data-[slot=sidebar-menu-button]:p-1.5!">
                    {#snippet child({ props })}
                        <!-- svelte-ignore a11y_invalid_attribute -->
                        <a href="#" {...props}>
                            <Icon name="tabler:inner-shadow-top" class="size-5!" />
                            <span class="text-base font-semibold">Acme Inc.</span>
                        </a>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>
    <SidebarContent>
        <NavMain items={data.navMain} />
        <NavDocuments items={data.documents} />
        <NavSecondary items={data.navSecondary} class="mt-auto" />
    </SidebarContent>
    <SidebarFooter>
        <NavUser user={data.user} />
    </SidebarFooter>
</Sidebar>
