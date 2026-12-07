<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { Skeleton } from '@/frontend/components/ui/skeleton';

    /**
     * define types
     *
     * shadcn's SidebarMenuSkeleton: a loading placeholder for a menu item, with a random text width.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        showIcon?: boolean;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { showIcon = false, ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define variable
     *
     * Random width between 50 and 90%, picked once per mount.
     */
    const width = `${Math.floor(Math.random() * 40) + 50}%`;
</script>

<div bind:this={ref} data-slot="sidebar-menu-skeleton" data-sidebar="menu-skeleton" class={['ui-sidebar-menu-skeleton', className]} {...rest}>
    {#if showIcon}
        <Skeleton class="ui-sidebar-menu-skeleton-icon" data-sidebar="menu-skeleton-icon" />
    {/if}
    <Skeleton class="ui-sidebar-menu-skeleton-text" data-sidebar="menu-skeleton-text" style="--skeleton-width: {width};" />
</div>
