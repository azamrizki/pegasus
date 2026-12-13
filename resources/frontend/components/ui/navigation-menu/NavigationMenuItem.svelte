<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLLiAttributes } from 'svelte/elements';

    import { getTabbables } from '@/frontend/lib/core/composables/useFocusScope.svelte';

    import { focusFirst, removeFromTabOrder } from '@/frontend/lib/ui/navigation-menu/utils';

    import { setNavigationMenuItemContext } from '@/frontend/lib/ui/navigation-menu/context';

    /**
     * define types
     */
    interface Props extends Omit<HTMLLiAttributes, 'value'> {
        value?: string;
        ref?: HTMLLIElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { value, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define variable
     *
     * The elements are only read by event handlers, so plain fields are enough.
     */
    const autoValue = $props.id();
    let restoreContentTabOrder = () => {};

    /**
     * move focus into the content: its first tabbable, or its last when entering backwards
     */
    function handleContentEntry(side: 'start' | 'end' = 'start') {
        if (!item.content) return;
        restoreContentTabOrder();
        const candidates = getTabbables(item.content);
        if (candidates.length) focusFirst(side === 'start' ? candidates : candidates.reverse());
    }

    /**
     * take the content out of the tab order while focus is elsewhere
     */
    function handleContentExit() {
        if (!item.content) return;
        const candidates = getTabbables(item.content);
        if (candidates.length) restoreContentTabOrder = removeFromTabOrder(candidates);
    }

    /**
     * define injection
     */
    const item = {
        get value() {
            return value || autoValue;
        },
        trigger: null as HTMLElement | null,
        content: null as HTMLElement | null,
        focusProxy: null as HTMLElement | null,
        wasEscapeClose: false,
        onEntryKeyDown: handleContentEntry,
        onFocusProxyEnter: handleContentEntry,
        onRootContentClose: handleContentExit,
        onContentFocusOutside: handleContentExit,
    };
    setNavigationMenuItemContext(item);
</script>

<li bind:this={ref} data-slot="navigation-menu-item" class={['ui-navigation-menu-item', className]} {...rest}>
    {@render children?.()}
</li>
