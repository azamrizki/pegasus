<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Sidebar, SidebarContent, SidebarHeader, SidebarRail } from '@/frontend/components/ui/sidebar';

    import { data } from './data';
    import NavFavorites from './NavFavorites.svelte';
    import NavMain from './NavMain.svelte';
    import NavSecondary from './NavSecondary.svelte';
    import NavWorkspaces from './NavWorkspaces.svelte';
    import TeamSwitcher from './TeamSwitcher.svelte';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();
</script>

<!--
    shadcn passes class="border-r-0", but tailwind-merge keeps the container's own `group-data-[side=left]:border-r`,
    whose higher specificity wins, so the border stays. Our base classes sit in @layer components, where any utility
    would beat them: the no-op class is left out to keep the reference's border.
-->
<Sidebar {...rest}>
    <SidebarHeader>
        <TeamSwitcher teams={data.teams} />
        <NavMain items={data.navMain} />
    </SidebarHeader>
    <SidebarContent>
        <NavFavorites favorites={data.favorites} />
        <NavWorkspaces workspaces={data.workspaces} />
        <NavSecondary items={data.navSecondary} class="mt-auto" />
    </SidebarContent>
    <SidebarRail />
</Sidebar>
