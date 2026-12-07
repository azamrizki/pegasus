<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';
    import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/frontend/components/ui/sidebar';

    import { data } from './data';
    import NavMain from './NavMain.svelte';
    import NavProjects from './NavProjects.svelte';
    import NavSecondary from './NavSecondary.svelte';
    import NavUser from './NavUser.svelte';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();
</script>

<Sidebar class="top-(--header-height) h-[calc(100svh-var(--header-height))]!" {...rest}>
    <SidebarHeader>
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg">
                    {#snippet child({ props })}
                        <!-- svelte-ignore a11y_invalid_attribute -->
                        <a href="#" {...props}>
                            <div class="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                                <Icon name="command" class="size-4" />
                            </div>
                            <div class="grid flex-1 text-left text-sm leading-tight">
                                <span class="truncate font-medium">Acme Inc</span>
                                <span class="truncate text-xs">Enterprise</span>
                            </div>
                        </a>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>
    <SidebarContent>
        <NavMain items={data.navMain} />
        <NavProjects projects={data.projects} />
        <NavSecondary items={data.navSecondary} class="mt-auto" />
    </SidebarContent>
    <SidebarFooter>
        <NavUser user={data.user} />
    </SidebarFooter>
</Sidebar>
