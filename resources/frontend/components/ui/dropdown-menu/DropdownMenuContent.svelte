<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';

    import { MenuContent } from '@/frontend/components/core/menu';
    import { focus } from '@/frontend/lib/core/composables/useFocusScope.svelte';
    import { menuCssVars } from '@/frontend/lib/core/composables/useMenu.svelte';

    import { getDropdownMenuContext } from '@/frontend/lib/ui/dropdown-menu/context';

    /**
     * define types
     *
     * shadcn's DropdownMenuContent: Radix's content inside a portal, 4px below its trigger.
     */
    type Props = ComponentProps<typeof MenuContent>;

    /**
     * define props
     */
    let {
        sideOffset = 4,
        ref = $bindable(null),
        class: className,
        onCloseAutoFocus,
        onInteractOutside,
        onPointerDownOutside,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const dropdown = getDropdownMenuContext();

    /**
     * define variable
     */
    let hasInteractedOutside = false;

    /**
     * give focus back to the trigger, unless the user went elsewhere
     */
    function handleCloseAutoFocus(event: Event) {
        onCloseAutoFocus?.(event);
        if (event.defaultPrevented) return;
        if (!hasInteractedOutside) focus(dropdown.trigger);
        hasInteractedOutside = false;
        event.preventDefault();
    }

    /**
     * a non-modal menu, or a right click, means the user interacted elsewhere
     */
    function handleInteractOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        onInteractOutside?.(event);
        if (event.defaultPrevented) return;
        const original = event.detail.originalEvent as PointerEvent;
        const ctrlLeftClick = original.button === 0 && original.ctrlKey === true;
        const isRightClick = original.button === 2 || ctrlLeftClick;
        if (!dropdown.modal || isRightClick) hasInteractedOutside = true;
    }

    /**
     * Pressing the trigger of a non-modal menu is left to the trigger, which toggles the menu itself.
     * (The shared layer listens in the capture phase, before the trigger; Radix's listens after it.)
     */
    function handlePointerDownOutside(event: PointerDownOutsideEvent) {
        onPointerDownOutside?.(event);
        if (dropdown.trigger?.contains(event.target as Node)) event.preventDefault();
    }
</script>

<MenuContent
    bind:ref
    id={dropdown.contentId}
    aria-labelledby={dropdown.triggerId}
    data-slot="dropdown-menu-content"
    class={['ui-dropdown-menu-content', className]}
    {sideOffset}
    cssVars={menuCssVars('dropdown-menu')}
    {...rest}
    onCloseAutoFocus={handleCloseAutoFocus}
    onInteractOutside={handleInteractOutside}
    onPointerDownOutside={handlePointerDownOutside}
/>
