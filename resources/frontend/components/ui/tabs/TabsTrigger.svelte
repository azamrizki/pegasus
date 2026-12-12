<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { getTabsContext, getTabsListContext } from '@/frontend/lib/ui/tabs/context';

    /**
     * define types
     */
    interface Props extends Omit<HTMLButtonAttributes, 'value'> {
        value: string;
        ref?: HTMLButtonElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { value, disabled = false, ref = $bindable(null), class: className, children, onmousedown, onkeydown, onfocus, ...rest }: Props = $props();

    /**
     * define injection
     */
    const tabs = getTabsContext();
    const group = getTabsListContext();

    /**
     * define variable
     */
    const id = $props.id();
    const isSelected = $derived(tabs.value === value);

    /**
     * define initialization
     */
    const item = group.item({ id, focusable: () => !disabled, active: () => isSelected });

    /**
     * select on a plain primary-button press; anything else must not move focus here
     */
    function handleMousedown(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onmousedown?.(event);
        if (event.defaultPrevented) return;
        if (!disabled && event.button === 0 && !event.ctrlKey) tabs.select(value);
        else event.preventDefault();
        if (!event.defaultPrevented) item.onmousedown(event);
    }

    /**
     * Space/Enter select the tab (the only way in manual activation), arrows rove
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented) return;
        if (event.key === ' ' || event.key === 'Enter') tabs.select(value);
        item.onkeydown(event);
    }

    /**
     * automatic activation selects the tab as soon as it gets focus
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onfocus?.(event);
        if (event.defaultPrevented) return;
        if (!isSelected && !disabled && tabs.activationMode !== 'manual') tabs.select(value);
        item.onfocus();
    }
</script>

<button
    bind:this={ref}
    type="button"
    role="tab"
    id={tabs.triggerId(value)}
    aria-selected={isSelected}
    aria-controls={tabs.contentId(value)}
    data-state={isSelected ? 'active' : 'inactive'}
    data-disabled={disabled ? '' : undefined}
    {disabled}
    tabindex={item.tabIndex}
    data-orientation={group.orientation}
    data-slot="tabs-trigger"
    class={['ui-tabs-trigger', className]}
    {...rest}
    onmousedown={handleMousedown}
    onkeydown={handleKeydown}
    onfocus={handleFocus}
    {@attach item.attach}
>
    {@render children?.()}
</button>
