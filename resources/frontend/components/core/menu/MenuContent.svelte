<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { FocusOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';

    import MenuContentImpl from './MenuContentImpl.svelte';
    import { getMenuContext, getMenuRootContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuContent: the root menu's content, modal (focus trapped, outside pointer events off, scroll
     * locked, focus outside ignored) or non-modal.
     */
    type Props = Omit<
        ComponentProps<typeof MenuContentImpl>,
        'trapFocus' | 'disableOutsidePointerEvents' | 'disableOutsideScroll' | 'onDismiss'
    >;

    /**
     * define props
     */
    let { ref = $bindable(null), onFocusOutside, ...rest }: Props = $props();

    /**
     * define injection
     */
    const root = getMenuRootContext();
    const menu = getMenuContext();

    /**
     * modal menus ignore focus moving outside (only possible programmatically)
     */
    function handleFocusOutside(event: FocusOutsideEvent) {
        onFocusOutside?.(event);
        if (root.modal) event.preventDefault();
    }
</script>

<MenuContentImpl
    bind:ref
    {...rest}
    trapFocus={root.modal && menu.open}
    disableOutsidePointerEvents={root.modal && menu.open}
    disableOutsideScroll={root.modal}
    onFocusOutside={handleFocusOutside}
    onDismiss={() => menu.setOpen(false)}
/>
