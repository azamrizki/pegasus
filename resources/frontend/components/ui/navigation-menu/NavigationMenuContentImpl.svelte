<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import type { NavigationMenuItemContext, NavigationMenuLayerHandlers } from '@/frontend/lib/ui/navigation-menu/context';

    import { dismissableLayer } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import { getTabbables } from '@/frontend/lib/core/composables/useFocusScope.svelte';

    import { FocusGroup } from '@/frontend/lib/ui/navigation-menu/focusGroup';
    import { ROOT_CONTENT_DISMISS, focusFirst } from '@/frontend/lib/ui/navigation-menu/utils';

    import { getNavigationMenuContext, setFocusGroupContext } from '@/frontend/lib/ui/navigation-menu/context';

    /**
     * define types
     *
     * Radix's NavigationMenuContentImpl: the dismissable, focus-grouped content element, rendered either under
     * its item (`viewport={false}`) or inside the Viewport.
     */
    interface Props extends HTMLAttributes<HTMLDivElement>, NavigationMenuLayerHandlers {
        item: NavigationMenuItemContext;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { item, onEscapeKeyDown, onFocusOutside, onPointerDownOutside, onInteractOutside, onkeydown, children, ...rest }: Props =
        $props();

    /**
     * define injection
     */
    const menu = getNavigationMenuContext();
    setFocusGroupContext(new FocusGroup(() => menu.dir));

    /**
     * define variable
     *
     * data-motion tells the content which way to slide when the open item changes (from-start/from-end when it
     * opens, to-start/to-end when it closes); it keeps its last value while the item is not involved.
     */
    const triggerId = $derived(`${menu.baseId}-trigger-${item.value}`);
    const contentId = $derived(`${menu.baseId}-content-${item.value}`);
    let previousMotion: string | null = null;
    const motion = $derived.by(() => {
        const values = menu.getTriggers().map((trigger) => trigger.value);
        if (menu.dir === 'rtl') values.reverse();
        const index = values.indexOf(menu.value);
        const prevIndex = values.indexOf(menu.previousValue);
        const isSelected = item.value === menu.value;
        const wasSelected = prevIndex === values.indexOf(item.value);
        if (!isSelected && !wasSelected) return previousMotion;
        let attribute: string | null = null;
        if (index !== prevIndex) {
            if (isSelected && prevIndex !== -1) attribute = index > prevIndex ? 'from-end' : 'from-start';
            else if (wasSelected && index !== -1) attribute = index > prevIndex ? 'to-start' : 'to-end';
        }
        previousMotion = attribute;
        return attribute;
    });

    /**
     * a link selection (or an outside dismissal) closes the menu and gives focus back to the trigger
     */
    const rootDismiss: Attachment<HTMLElement> = (node) => {
        const handleClose = () => {
            menu.onItemDismiss();
            item.onRootContentClose();
            if (node.contains(document.activeElement)) item.trigger?.focus();
        };
        node.addEventListener(ROOT_CONTENT_DISMISS, handleClose);
        return () => node.removeEventListener(ROOT_CONTENT_DISMISS, handleClose);
    };

    /**
     * Tab moves through the content; past its last tabbable focus goes to the trigger's focus proxy, so the
     * next Tab continues after the trigger as if the content sat right behind it
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented) return;
        const isMetaKey = event.altKey || event.ctrlKey || event.metaKey;
        if (event.key !== 'Tab' || isMetaKey) return;
        const candidates = getTabbables(event.currentTarget);
        const index = candidates.findIndex((candidate) => candidate === document.activeElement);
        const next = event.shiftKey ? candidates.slice(0, index).reverse() : candidates.slice(index + 1);
        if (focusFirst(next)) event.preventDefault();
        else item.focusProxy?.focus();
    }

    /**
     * Escape closes the item; remember it so the hover doesn't reopen it right away
     */
    function handleEscapeKeyDown(event: KeyboardEvent) {
        onEscapeKeyDown?.(event);
        if (!event.defaultPrevented) item.wasEscapeClose = true;
    }

    /**
     * focus moving to the menu (a trigger, another content) or coming from outside it doesn't close
     */
    function handleFocusOutside(event: FocusOutsideEvent) {
        onFocusOutside?.(event);
        if (event.defaultPrevented) return;
        item.onContentFocusOutside();
        const target = event.target as Node | null;
        const relatedTarget = event.detail.originalEvent.relatedTarget as Node | null;
        const focusMovedIntoMenu = menu.root?.contains(target) ?? false;
        const focusCameFromMenu = menu.root?.contains(relatedTarget) ?? false;
        if (focusMovedIntoMenu || !focusCameFromMenu) event.preventDefault();
    }

    /**
     * pressing a trigger or the viewport is not an outside press (the trigger toggles by itself)
     */
    function handlePointerDownOutside(event: PointerDownOutsideEvent) {
        onPointerDownOutside?.(event);
        if (event.defaultPrevented) return;
        const target = event.target as Node | null;
        const isTrigger = menu.getTriggers().some((trigger) => trigger.node.contains(target));
        const isRootViewport = menu.viewport?.contains(target) ?? false;
        if (isTrigger || isRootViewport) event.preventDefault();
    }

    /**
     * Radix dismisses through a bubbling event, so the content's own close handler runs
     */
    function dismiss(node: HTMLElement) {
        node.dispatchEvent(new Event(ROOT_CONTENT_DISMISS, { bubbles: true, cancelable: true }));
    }

    /**
     * the dismissable layer of this content
     */
    const layer: Attachment<HTMLElement> = (node) =>
        dismissableLayer(() => ({
            onEscapeKeyDown: handleEscapeKeyDown,
            onFocusOutside: handleFocusOutside,
            onPointerDownOutside: handlePointerDownOutside,
            onInteractOutside,
            onDismiss: () => dismiss(node),
        }))(node);
</script>

<div
    dir={menu.dir}
    id={contentId}
    aria-labelledby={triggerId}
    data-motion={motion}
    data-orientation={menu.orientation}
    {...rest}
    onkeydown={handleKeydown}
    {@attach rootDismiss}
    {@attach layer}
>
    {@render children?.()}
</div>
