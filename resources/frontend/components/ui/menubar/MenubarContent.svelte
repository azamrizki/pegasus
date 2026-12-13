<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';

    import { MenuContent } from '@/frontend/components/core/menu';
    import { composeEventHandlers, menuCssVars, wrapArray } from '@/frontend/lib/core/composables/useMenu.svelte';

    import { getMenubarContext, getMenubarMenuContext } from '@/frontend/lib/ui/menubar/context';

    /**
     * define types
     *
     * shadcn's MenubarContent: Radix's non-modal content in a portal, under its trigger. ArrowLeft and
     * ArrowRight move to the previous/next menu of the bar.
     */
    type Props = ComponentProps<typeof MenuContent>;

    /**
     * define props
     */
    let {
        align = 'start',
        alignOffset = -4,
        sideOffset = 8,
        ref = $bindable(null),
        class: className,
        onCloseAutoFocus,
        onFocusOutside,
        onInteractOutside,
        onPointerDownOutside,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const menubar = getMenubarContext();
    const menubarMenu = getMenubarMenuContext();

    /**
     * define variable
     */
    let hasInteractedOutside = false;

    /**
     * true when the node sits in one of the bar's triggers
     */
    function isMenubarTrigger(target: EventTarget | null): boolean {
        return menubar.group.getItems().some((item) => item.node?.contains(target as Node));
    }

    /**
     * focus goes back to the trigger only when the whole bar closed without an outside interaction
     */
    function handleCloseAutoFocus(event: Event) {
        onCloseAutoFocus?.(event);
        if (event.defaultPrevented) return;
        const menubarOpen = Boolean(menubar.value);
        if (!menubarOpen && !hasInteractedOutside) menubarMenu.trigger?.focus();
        hasInteractedOutside = false;
        event.preventDefault();
    }

    /**
     * focus moving to a trigger of the bar is not "outside"
     */
    function handleFocusOutside(event: FocusOutsideEvent) {
        onFocusOutside?.(event);
        if (!event.defaultPrevented && isMenubarTrigger(event.target)) event.preventDefault();
    }

    /**
     * A press on a trigger of the bar is left to that trigger (it opens, switches or closes the menu).
     * (The shared layer listens in the capture phase, before the trigger; Radix's listens after it.)
     */
    function handlePointerDownOutside(event: PointerDownOutsideEvent) {
        onPointerDownOutside?.(event);
        if (isMenubarTrigger(event.target)) event.preventDefault();
    }

    /**
     * remember an outside interaction
     */
    function handleInteractOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        onInteractOutside?.(event);
        if (!event.defaultPrevented) hasInteractedOutside = true;
    }

    /**
     * only a keyboard opening from the trigger moves focus to the first item
     */
    function handleEntryFocus(event: Event) {
        if (!menubarMenu.wasKeyboardTriggerOpen) event.preventDefault();
    }

    /**
     * ArrowLeft/ArrowRight open the previous/next menu, except where a submenu takes the key
     */
    function handleKeyDown(event: KeyboardEvent) {
        if (!['ArrowRight', 'ArrowLeft'].includes(event.key)) return;
        const target = event.target as HTMLElement;
        const targetIsSubTrigger = target.hasAttribute('data-radix-menubar-subtrigger');
        const isKeyDownInsideSubMenu = target.closest('[data-radix-menubar-content]') !== ref;
        const prevMenuKey = menubar.dir === 'rtl' ? 'ArrowRight' : 'ArrowLeft';
        const isPrevKey = prevMenuKey === event.key;
        if (!isPrevKey && targetIsSubTrigger) return;
        if (isKeyDownInsideSubMenu && isPrevKey) return;
        const items = menubar.group.getItems().filter((item) => item.focusable);
        let candidateValues = items.map((item) => item.id);
        if (isPrevKey) candidateValues.reverse();
        const currentIndex = candidateValues.indexOf(menubarMenu.value);
        candidateValues = menubar.loop
            ? wrapArray(candidateValues, currentIndex + 1)
            : candidateValues.slice(currentIndex + 1);
        const [nextValue] = candidateValues;
        if (nextValue) menubar.onMenuOpen(nextValue);
    }
</script>

<MenuContent
    bind:ref
    id={menubarMenu.contentId}
    aria-labelledby={menubarMenu.triggerId}
    data-radix-menubar-content=""
    data-slot="menubar-content"
    class={['ui-menubar-content', className]}
    {sideOffset}
    {alignOffset}
    cssVars={menuCssVars('menubar')}
    {...rest}
    {align}
    onCloseAutoFocus={handleCloseAutoFocus}
    onFocusOutside={handleFocusOutside}
    onInteractOutside={handleInteractOutside}
    onPointerDownOutside={handlePointerDownOutside}
    onEntryFocus={handleEntryFocus}
    onkeydown={composeEventHandlers(onkeydown, handleKeyDown, { checkForDefaultPrevented: false })}
/>
