<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarRail } from '@/frontend/components/ui/sidebar';

    import { data } from './data';
    import NavMain from './NavMain.svelte';
    import NavProjects from './NavProjects.svelte';
    import NavUser from './NavUser.svelte';
    import TeamSwitcher from './TeamSwitcher.svelte';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();
</script>

<Sidebar collapsible="icon" {...rest}>
    <SidebarHeader>
        <TeamSwitcher teams={data.teams} />
    </SidebarHeader>
    <SidebarContent>
        <NavMain items={data.navMain} />
        <NavProjects projects={data.projects} />
    </SidebarContent>
    <SidebarFooter>
        <NavUser user={data.user} />
    </SidebarFooter>
    <SidebarRail />
</Sidebar>
