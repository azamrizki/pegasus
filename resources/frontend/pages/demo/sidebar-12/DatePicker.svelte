<script lang="ts">
    /**
     * define import
     *
     * shadcn targets today's cell with `[role=gridcell].bg-accent` (react-day-picker puts the `today` class string
     * on the cell). Our Calendar marks it with `rdp-today` and keeps `bg-accent` in its CSS, so that class is used.
     */
    import { Calendar } from '@/frontend/components/ui/calendar';
    import { SidebarGroup, SidebarGroupContent } from '@/frontend/components/ui/sidebar';
</script>

<SidebarGroup class="px-0">
    <SidebarGroupContent>
        <Calendar
            class="[&_[role=gridcell]]:w-[33px] [&_[role=gridcell].rdp-today]:bg-sidebar-primary [&_[role=gridcell].rdp-today]:text-sidebar-primary-foreground"
        />
    </SidebarGroupContent>
</SidebarGroup>
