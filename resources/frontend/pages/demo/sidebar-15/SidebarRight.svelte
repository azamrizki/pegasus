<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        SidebarSeparator,
    } from '@/frontend/components/ui/sidebar';

    import Calendars from './Calendars.svelte';
    import { data } from './data';
    import DatePicker from './DatePicker.svelte';
    import NavUser from './NavUser.svelte';

    /**
     * define props
     */
    let { ...rest }: ComponentProps<typeof Sidebar> = $props();
</script>

<Sidebar collapsible="none" class="sticky top-0 hidden h-svh border-l lg:flex" {...rest}>
    <SidebarHeader class="h-16 border-b border-sidebar-border">
        <NavUser user={data.user} />
    </SidebarHeader>
    <SidebarContent>
        <DatePicker />
        <SidebarSeparator class="mx-0" />
        <Calendars calendars={data.calendars} />
    </SidebarContent>
    <SidebarFooter>
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton>
                    <Icon name="plus" />
                    <span>New Calendar</span>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarFooter>
</Sidebar>
