<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { TabsListVariant } from '@/frontend/types/components/ui/tabs';

    import { useRovingFocus } from '@/frontend/lib/core/composables/useRovingFocus.svelte';
    import { getTabsContext, setTabsListContext } from '@/frontend/lib/ui/tabs/context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        variant?: TabsListVariant;
        loop?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { variant = 'default', loop = true, ref = $bindable(null), class: className, children, onmousedown, onfocus, onblur, ...rest }: Props = $props();

    /**
     * define injection
     */
    const tabs = getTabsContext();

    /**
     * define initialization
     *
     * Roving focus: the triggers share one tab stop and the arrow keys of the orientation move between them.
     */
    const group = useRovingFocus({ orientation: () => tabs.orientation, dir: () => tabs.dir, loop: () => loop });

    setTabsListContext(group);

    /**
     * run the roving-focus root handlers after the consumer's own
     */
    function handleMousedown(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onmousedown?.(event);
        if (!event.defaultPrevented) group.onmousedown();
    }

    /**
     * forward keyboard focus on the list to the selected trigger
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onfocus?.(event);
        if (!event.defaultPrevented) group.onfocus(event);
    }

    /**
     * the list becomes a tab stop again once focus leaves it
     */
    function handleBlur(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onblur?.(event);
        if (!event.defaultPrevented) group.onblur();
    }
</script>

<div
    bind:this={ref}
    role="tablist"
    aria-orientation={tabs.orientation}
    {...group.rootProps}
    style:outline="none"
    data-slot="tabs-list"
    data-variant={variant}
    class={['ui-tabs-list', 'group/tabs-list', className]}
    {...rest}
    onmousedown={handleMousedown}
    onfocus={handleFocus}
    onblur={handleBlur}
>
    {@render children?.()}
</div>
