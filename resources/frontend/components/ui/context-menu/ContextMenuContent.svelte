<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';

    import { MenuContent } from '@/frontend/components/core/menu';
    import { menuCssVars } from '@/frontend/lib/core/composables/useMenu.svelte';

    import { getContextMenuContext } from '@/frontend/lib/ui/context-menu/context';

    /**
     * define types
     *
     * shadcn's ContextMenuContent: Radix's content inside a portal, on the right of the pointer, 2px away.
     */
    type Props = ComponentProps<typeof MenuContent>;

    /**
     * define props
     */
    let {
        side = 'right',
        sideOffset = 2,
        align = 'start',
        ref = $bindable(null),
        class: className,
        onCloseAutoFocus,
        onInteractOutside,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const contextMenu = getContextMenuContext();

    /**
     * define variable
     */
    let hasInteractedOutside = false;

    /**
     * after an outside interaction of a non-modal menu, focus stays where the user put it
     */
    function handleCloseAutoFocus(event: Event) {
        onCloseAutoFocus?.(event);
        if (!event.defaultPrevented && hasInteractedOutside) event.preventDefault();
        hasInteractedOutside = false;
    }

    /**
     * remember an outside interaction of a non-modal menu
     */
    function handleInteractOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        onInteractOutside?.(event);
        if (!event.defaultPrevented && !contextMenu.modal) hasInteractedOutside = true;
    }
</script>

<MenuContent
    bind:ref
    data-slot="context-menu-content"
    class={['ui-context-menu-content', className]}
    {side}
    {sideOffset}
    {align}
    cssVars={menuCssVars('context-menu')}
    {...rest}
    onCloseAutoFocus={handleCloseAutoFocus}
    onInteractOutside={handleInteractOutside}
/>
