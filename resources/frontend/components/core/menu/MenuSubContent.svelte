<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { FocusOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';

    import { SUB_CLOSE_KEYS, composeEventHandlers } from '@/frontend/lib/core/composables/useMenu.svelte';

    import MenuContentImpl from './MenuContentImpl.svelte';
    import { getMenuContext, getMenuRootContext, getMenuSubContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuSubContent: never modal, placed on the trigger's right (left in rtl), closed by ArrowLeft
     * (focus back on the trigger) or by focus moving anywhere but its trigger. Escape closes the whole menu.
     * It always renders in a portal, since the shared Popper positions against the viewport.
     */
    type Props = Omit<
        ComponentProps<typeof MenuContentImpl>,
        | 'side'
        | 'trapFocus'
        | 'disableOutsidePointerEvents'
        | 'disableOutsideScroll'
        | 'onDismiss'
        | 'onOpenAutoFocus'
        | 'onCloseAutoFocus'
    >;

    /**
     * define props
     */
    let {
        align = 'start',
        ref = $bindable(null),
        onFocusOutside,
        onEscapeKeyDown,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const root = getMenuRootContext();
    const menu = getMenuContext();
    const sub = getMenuSubContext();

    /**
     * opened from the keyboard, the submenu takes focus (its first item follows through the entry focus)
     */
    function handleOpenAutoFocus(event: Event) {
        if (root.isUsingKeyboard) ref?.focus();
        event.preventDefault();
    }

    /**
     * focus moving anywhere but the trigger closes the submenu
     */
    function handleFocusOutside(event: FocusOutsideEvent) {
        onFocusOutside?.(event);
        if (!event.defaultPrevented && event.target !== sub.trigger) menu.setOpen(false);
    }

    /**
     * Escape in a submenu closes the whole menu
     */
    function handleEscapeKeyDown(event: KeyboardEvent) {
        onEscapeKeyDown?.(event);
        if (event.defaultPrevented) return;
        root.onClose();
        event.preventDefault();
    }

    /**
     * ArrowLeft (ArrowRight in rtl) closes the submenu and focuses its trigger
     */
    function handleKeyDown(event: KeyboardEvent) {
        const isKeyDownInside = !!ref?.contains(event.target as Node);
        const isCloseKey = SUB_CLOSE_KEYS[root.dir].includes(event.key);
        if (isKeyDownInside && isCloseKey) {
            menu.setOpen(false);
            sub.trigger?.focus();
            event.preventDefault();
        }
    }
</script>

<MenuContentImpl
    bind:ref
    id={sub.contentId}
    aria-labelledby={sub.triggerId}
    {...rest}
    {align}
    side={root.dir === 'rtl' ? 'left' : 'right'}
    onOpenAutoFocus={handleOpenAutoFocus}
    onCloseAutoFocus={(event) => event.preventDefault()}
    onFocusOutside={handleFocusOutside}
    onEscapeKeyDown={handleEscapeKeyDown}
    onkeydown={composeEventHandlers(onkeydown, handleKeyDown)}
/>
