<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { useIsMobile } from '@/frontend/composables/useIsMobile.svelte';
    import { useShortcut } from '@/frontend/composables/useShortcut';

    import { TooltipProvider } from '@/frontend/components/ui/tooltip';

    import {
        SIDEBAR_COOKIE_MAX_AGE,
        SIDEBAR_COOKIE_NAME,
        SIDEBAR_KEYBOARD_SHORTCUT,
        SIDEBAR_WIDTH,
        SIDEBAR_WIDTH_ICON,
        setSidebarContext,
    } from '@/frontend/lib/ui/sidebar/context';

    /**
     * define types
     *
     * shadcn's SidebarProvider: holds the open state (desktop) and the open state of the mobile sheet, writes
     * the `sidebar_state` cookie on every change, and toggles with `mod+b` (⌘B / Ctrl+B). The consumer's `style` comes
     * after the width variables, so it can override them.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultOpen = true,
        open = $bindable(defaultOpen),
        onOpenChange,
        ref = $bindable(null),
        class: className,
        style,
        children,
        ...rest
    }: Props = $props();

    /**
     * define initialization
     */
    const mobile = useIsMobile();
    const shortcut = useShortcut();

    /**
     * define variable
     */
    let openMobile = $state(false);

    const sidebarState = $derived(open ? 'expanded' : 'collapsed');
    const wrapperStyle = $derived(`--sidebar-width: ${SIDEBAR_WIDTH}; --sidebar-width-icon: ${SIDEBAR_WIDTH_ICON};${style ? ` ${style}` : ''}`);

    /**
     * define injection
     */
    setSidebarContext({
        get state() {
            return sidebarState;
        },
        get open() {
            return open;
        },
        setOpen,
        get openMobile() {
            return openMobile;
        },
        setOpenMobile,
        get isMobile() {
            return mobile.matches;
        },
        toggleSidebar,
    });

    /**
     * change the desktop state and keep it in the cookie
     */
    function setOpen(value: boolean) {
        open = value;
        onOpenChange?.(value);
        document.cookie = `${SIDEBAR_COOKIE_NAME}=${value}; path=/; max-age=${SIDEBAR_COOKIE_MAX_AGE}`;
    }

    /**
     * change the open state of the mobile sheet
     */
    function setOpenMobile(value: boolean) {
        openMobile = value;
    }

    /**
     * toggle the sheet on mobile, the sidebar otherwise
     */
    function toggleSidebar() {
        if (mobile.matches) setOpenMobile(!openMobile);
        else setOpen(!open);
    }

    /**
     * `mod+b` (⌘B / Ctrl+B) toggles the sidebar
     */
    function handleKeyDown(event: KeyboardEvent) {
        if (shortcut.match(event, SIDEBAR_KEYBOARD_SHORTCUT)) {
            event.preventDefault();
            toggleSidebar();
        }
    }
</script>

<svelte:window onkeydown={handleKeyDown} />

<TooltipProvider delayDuration={0}>
    <div bind:this={ref} data-slot="sidebar-wrapper" style={wrapperStyle} class={['ui-sidebar-wrapper', 'group/sidebar-wrapper', className]} {...rest}>
        {@render children?.()}
    </div>
</TooltipProvider>
