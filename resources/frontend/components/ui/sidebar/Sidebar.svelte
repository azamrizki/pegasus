<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { SidebarCollapsible, SidebarSide, SidebarVariant } from '@/frontend/types/components/ui/sidebar';

    import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/frontend/components/ui/sheet';

    import { SIDEBAR_WIDTH_MOBILE, getSidebarContext } from '@/frontend/lib/ui/sidebar/context';

    /**
     * define types
     *
     * shadcn's Sidebar renders one of three trees: a plain panel (`collapsible="none"`), a Sheet on mobile, or
     * the desktop gap + fixed container. On desktop, `class` and the other attributes go on the container,
     * like in shadcn; the variant and side classes are picked in CSS from the outer element's data attributes.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        side?: SidebarSide;
        variant?: SidebarVariant;
        collapsible?: SidebarCollapsible;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { side = 'left', variant = 'sidebar', collapsible = 'offcanvas', ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const sidebar = getSidebarContext();
</script>

{#if collapsible === 'none'}
    <div bind:this={ref} data-slot="sidebar" class={['ui-sidebar-static', className]} {...rest}>
        {@render children?.()}
    </div>
{:else if sidebar.isMobile}
    <Sheet open={sidebar.openMobile} onOpenChange={sidebar.setOpenMobile}>
        <SheetContent
            data-sidebar="sidebar"
            data-slot="sidebar"
            data-mobile="true"
            class="ui-sidebar-mobile"
            style="--sidebar-width: {SIDEBAR_WIDTH_MOBILE}; pointer-events: auto;"
            {side}
        >
            <SheetHeader class="sr-only">
                <SheetTitle>Sidebar</SheetTitle>
                <SheetDescription>Displays the mobile sidebar.</SheetDescription>
            </SheetHeader>
            <div class="ui-sidebar-mobile-inner">
                {@render children?.()}
            </div>
        </SheetContent>
    </Sheet>
{:else}
    <div
        class={['ui-sidebar', 'group', 'peer']}
        data-state={sidebar.state}
        data-collapsible={sidebar.state === 'collapsed' ? collapsible : ''}
        data-variant={variant}
        data-side={side}
        data-slot="sidebar"
    >
        <div data-slot="sidebar-gap" class="ui-sidebar-gap"></div>
        <div bind:this={ref} data-slot="sidebar-container" class={['ui-sidebar-container', className]} {...rest}>
            <div data-sidebar="sidebar" data-slot="sidebar-inner" class="ui-sidebar-inner">
                {@render children?.()}
            </div>
        </div>
    </div>
{/if}
