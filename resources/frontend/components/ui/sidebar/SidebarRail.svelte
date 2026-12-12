<script lang="ts">
    /**
     * define import
     */
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { getSidebarContext } from '@/frontend/lib/ui/sidebar/context';

    /**
     * define types
     *
     * shadcn's SidebarRail: the thin hit area on the sidebar's edge that toggles it.
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define injection
     */
    const sidebar = getSidebarContext();
</script>

<button
    bind:this={ref}
    data-sidebar="rail"
    data-slot="sidebar-rail"
    aria-label="Toggle Sidebar"
    tabindex={-1}
    onclick={sidebar.toggleSidebar}
    title="Toggle Sidebar"
    class={['ui-sidebar-rail', className]}
    {...rest}
></button>
