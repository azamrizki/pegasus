<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { NavigationMenuLayerHandlers, NavigationMenuViewportContent } from '@/frontend/lib/ui/navigation-menu/context';

    import { onDestroy, untrack } from 'svelte';
    import { createAttachmentKey } from 'svelte/attachments';
    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';

    import NavigationMenuContentImpl from './NavigationMenuContentImpl.svelte';

    import { whenMouse } from '@/frontend/lib/ui/navigation-menu/utils';

    import { getNavigationMenuContext, getNavigationMenuItemContext } from '@/frontend/lib/ui/navigation-menu/context';

    /**
     * define types
     *
     * With a Viewport, the content hands itself to it (Radix's ViewportContentMounter) and renders nothing here;
     * without one it renders under its item.
     */
    interface Props extends HTMLAttributes<HTMLDivElement>, NavigationMenuLayerHandlers {
        forceMount?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        forceMount = false,
        onEscapeKeyDown,
        onPointerDownOutside,
        onFocusOutside,
        onInteractOutside,
        ref = $bindable(null),
        class: className,
        style,
        onpointerenter,
        onpointerleave,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const menu = getNavigationMenuContext();
    const item = getNavigationMenuItemContext();

    /**
     * define variable
     */
    const open = $derived(item.value === menu.value);
    const presence = usePresence(() => forceMount || open);
    const refKey = createAttachmentKey();

    const track: Attachment<HTMLElement> = (node) => {
        ref = node as HTMLDivElement;
        item.content = node;
        return () => {
            if (item.content === node) item.content = null;
            if (ref === node) ref = null;
        };
    };

    const contentProps = $derived({
        'data-slot': 'navigation-menu-content',
        ...rest,
        'data-state': open ? 'open' : 'closed',
        'class': ['ui-navigation-menu-content', className],
        style,
        onpointerenter,
        onpointerleave,
        [refKey]: track,
    } as HTMLAttributes<HTMLDivElement>);

    const handlers = $derived({ onEscapeKeyDown, onPointerDownOutside, onFocusOutside, onInteractOutside });

    /** the shape the Viewport reads; getters keep it in sync with the props */
    const viewportContent: NavigationMenuViewportContent = {
        item,
        get forceMount() {
            return forceMount;
        },
        get props() {
            return contentProps;
        },
        get handlers() {
            return handlers;
        },
        get children() {
            return children;
        },
    };

    untrack(() => menu.viewportContent.set(item.value, viewportContent));
    onDestroy(() => {
        if (menu.viewportContent.get(item.value) === viewportContent) menu.viewportContent.delete(item.value);
    });

    /**
     * hovering the content keeps the menu open
     */
    function handlePointerEnter(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerenter?.(event);
        if (!event.defaultPrevented) menu.onContentEnter();
    }

    /**
     * leaving the content with the mouse starts closing the menu
     */
    function handlePointerLeave(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerleave?.(event);
        if (!event.defaultPrevented) whenMouse(menu.onContentLeave)(event);
    }
</script>

{#if !menu.hasViewport && presence.isPresent}
    <NavigationMenuContentImpl
        {...contentProps}
        {item}
        {...handlers}
        style={`${!open ? 'pointer-events: none;' : ''}${style ?? ''}` || undefined}
        onpointerenter={handlePointerEnter}
        onpointerleave={handlePointerLeave}
        {@attach presence.attach}
    >
        {@render children?.()}
    </NavigationMenuContentImpl>
{/if}
