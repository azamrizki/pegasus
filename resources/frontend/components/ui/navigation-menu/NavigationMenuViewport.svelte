<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';

    import { onDestroy, untrack } from 'svelte';
    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';

    import NavigationMenuViewportItem from './NavigationMenuViewportItem.svelte';

    import { observeResize, whenMouse } from '@/frontend/lib/ui/navigation-menu/utils';

    import { getNavigationMenuContext } from '@/frontend/lib/ui/navigation-menu/context';

    /**
     * define types
     *
     * The shared box every content renders into. It takes the size of the active content through
     * --radix-navigation-menu-viewport-width/height, so it can animate between contents of different sizes.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        forceMount?: boolean;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { forceMount = false, ref = $bindable(null), class: className, style, onpointerenter, onpointerleave, ...rest }: Props =
        $props();

    /**
     * define injection
     */
    const menu = getNavigationMenuContext();
    untrack(() => (menu.hasViewport = true));
    onDestroy(() => (menu.hasViewport = false));

    /**
     * define variable
     */
    const open = $derived(Boolean(menu.value));
    const presence = usePresence(() => forceMount || open);
    const activeContentValue = $derived(open ? menu.value : menu.previousValue);
    let activeContent = $state.raw<HTMLElement | null>(null);
    let size = $state.raw<{ width: number; height: number } | null>(null);

    const sizeStyle = $derived(
        size
            ? `--radix-navigation-menu-viewport-width: ${size.width}px; --radix-navigation-menu-viewport-height: ${size.height}px;`
            : '',
    );

    /**
     * register the viewport element and follow the active content's size
     */
    const track: Attachment<HTMLElement> = (node) => {
        menu.viewport = node;
        return () => {
            if (menu.viewport === node) menu.viewport = null;
        };
    };

    const measure: Attachment<HTMLElement> = () => {
        const content = activeContent;
        if (!content) return;
        return observeResize([content], () => (size = { width: content.offsetWidth, height: content.offsetHeight }));
    };

    /**
     * hovering the viewport keeps the menu open
     */
    function handlePointerEnter(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerenter?.(event);
        if (!event.defaultPrevented) menu.onContentEnter();
    }

    /**
     * leaving it with the mouse starts closing the menu
     */
    function handlePointerLeave(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerleave?.(event);
        if (!event.defaultPrevented) whenMouse(menu.onContentLeave)(event);
    }
</script>

<div class="ui-navigation-menu-viewport-wrapper">
    {#if presence.isPresent}
        <div
            bind:this={ref}
            data-state={open ? 'open' : 'closed'}
            data-orientation={menu.orientation}
            data-slot="navigation-menu-viewport"
            class={['ui-navigation-menu-viewport', className]}
            style={`${!open ? 'pointer-events: none; ' : ''}${sizeStyle}${style ?? ''}` || undefined}
            {...rest}
            onpointerenter={handlePointerEnter}
            onpointerleave={handlePointerLeave}
            {@attach presence.attach}
            {@attach track}
            {@attach measure}
        >
            {#each menu.viewportContent as [value, content] (value)}
                <NavigationMenuViewportItem
                    {content}
                    active={activeContentValue === value}
                    onActiveContentChange={(node) => (activeContent = node)}
                />
            {/each}
        </div>
    {/if}
</div>
