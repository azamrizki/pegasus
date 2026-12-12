<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import type { ToggleSize, ToggleVariant } from '@/frontend/components/ui/toggle';

    import { getToggleGroupContext } from '@/frontend/lib/ui/toggle-group/context';

    /**
     * define types
     *
     * The item is styled by the Toggle classes (`ui-toggle`, shadcn's toggleVariants) plus its own.
     */
    interface Props extends Omit<HTMLButtonAttributes, 'value'> {
        value: string;
        variant?: ToggleVariant;
        size?: ToggleSize;
        ref?: HTMLButtonElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { value, variant, size, disabled = false, ref = $bindable(null), class: className, children, onclick, onmousedown, onfocus, onkeydown, ...rest }: Props = $props();

    /**
     * define injection
     */
    const toggleGroup = getToggleGroupContext();

    /**
     * define variable
     */
    const id = $props.id();
    const pressed = $derived(toggleGroup.isPressed(value));
    const isDisabled = $derived(toggleGroup.disabled || disabled);

    /**
     * define initialization
     */
    const item = toggleGroup.group.item({ id, focusable: () => !isDisabled, active: () => pressed });

    /**
     * press or release the item after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (event.defaultPrevented || isDisabled) return;
        if (pressed) toggleGroup.deactivate(value);
        else toggleGroup.activate(value);
    }

    /**
     * a click makes the item the group's tab stop
     */
    function handleMousedown(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onmousedown?.(event);
        if (toggleGroup.rovingFocus && !event.defaultPrevented) item.onmousedown(event);
    }

    /**
     * focus makes the item the group's tab stop
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onfocus?.(event);
        if (toggleGroup.rovingFocus && !event.defaultPrevented) item.onfocus();
    }

    /**
     * arrows, Home and End move between the items
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onkeydown?.(event);
        if (toggleGroup.rovingFocus && !event.defaultPrevented) item.onkeydown(event);
    }
</script>

<button
    bind:this={ref}
    type="button"
    role={toggleGroup.type === 'single' ? 'radio' : undefined}
    aria-checked={toggleGroup.type === 'single' ? pressed : undefined}
    aria-pressed={toggleGroup.type === 'single' ? undefined : pressed}
    data-state={pressed ? 'on' : 'off'}
    data-disabled={isDisabled ? '' : undefined}
    disabled={isDisabled}
    tabindex={toggleGroup.rovingFocus ? item.tabIndex : undefined}
    data-orientation={toggleGroup.rovingFocus ? toggleGroup.group.orientation : undefined}
    data-slot="toggle-group-item"
    data-variant={toggleGroup.variant || variant || 'default'}
    data-size={toggleGroup.size || size || 'default'}
    data-spacing={toggleGroup.spacing}
    class={['ui-toggle', 'ui-toggle-group-item', className]}
    {...rest}
    onclick={handleClick}
    onmousedown={handleMousedown}
    onfocus={handleFocus}
    onkeydown={handleKeydown}
    {@attach item.attach}
>
    {@render children?.()}
</button>
