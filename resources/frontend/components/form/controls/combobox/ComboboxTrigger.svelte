<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { Icon } from '@/frontend/components/ui/icon';

    import { getComboboxContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.Trigger with shadcn's chevron. Next to an input it is a pointer-only toggle
     * (tabindex -1, focus stays in the input); with the input inside the popup it is the combobox itself.
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        id: idProp,
        disabled: disabledProp = false,
        ref = $bindable(null),
        class: className,
        children,
        onmousedown,
        onclick,
        onkeydown,
        onpointerdown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();

    /**
     * define variable
     */
    let pointerType = '';
    const disabled = $derived(combobox.disabled || !!disabledProp);
    const inside = $derived(combobox.inputInsidePopup);

    /**
     * register as the combobox trigger (anchor when the input is inside the popup)
     */
    function track(node: HTMLButtonElement) {
        combobox.triggerElement = node;
        return () => {
            if (combobox.triggerElement === node) combobox.triggerElement = null;
        };
    }

    /**
     * remember the pointer type: touch doesn't move the focus to the input
     */
    function handlePointerDown(event: PointerEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onpointerdown?.(event);
        pointerType = event.pointerType;
    }

    /**
     * a press keeps the focus in the input and toggles the list (floating-ui's useClick on mousedown)
     */
    function handleMouseDown(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onmousedown?.(event);
        if (event.defaultPrevented || disabled) return;
        if (pointerType !== 'touch') {
            combobox.inputElement?.focus();
            if (!inside) event.preventDefault();
        }
        if (event.button === 0) combobox.setOpen(!combobox.open, 'trigger-press');
    }

    /**
     * a keyboard click (Enter/Space on the focused trigger) toggles the list
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (event.defaultPrevented || disabled || event.detail !== 0) return;
        combobox.setOpen(!combobox.open, 'trigger-press');
    }

    /**
     * ArrowDown/ArrowUp open the list and move the focus to the input
     */
    function handleKeyDown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented || disabled) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            event.stopPropagation();
            combobox.setOpen(true, 'list-navigation', event.key === 'ArrowDown' ? 'first' : 'last');
            combobox.inputElement?.focus();
        }
    }
</script>

<button
    bind:this={ref}
    type="button"
    id={inside ? (idProp ?? combobox.id) : idProp}
    tabindex={inside ? 0 : -1}
    role={inside ? 'combobox' : undefined}
    aria-expanded={combobox.open}
    aria-haspopup={inside ? 'dialog' : 'listbox'}
    aria-controls={combobox.open ? (inside ? `${combobox.id}-popup` : combobox.listId) : undefined}
    data-slot="combobox-trigger"
    data-popup-open={combobox.open ? '' : undefined}
    data-pressed={combobox.open ? '' : undefined}
    data-disabled={disabled ? '' : undefined}
    data-readonly={combobox.readOnly ? '' : undefined}
    data-popup-side={combobox.popupSide ?? undefined}
    data-list-empty={combobox.listEmpty ? '' : undefined}
    data-placeholder={combobox.hasSelectedValue ? undefined : ''}
    class={['ui-combobox-trigger', className]}
    {disabled}
    {...rest}
    onpointerdown={handlePointerDown}
    onmousedown={handleMouseDown}
    onclick={handleClick}
    onkeydown={handleKeyDown}
    {@attach track}
>
    {@render children?.()}
    <Icon name="chevron-down" data-slot="combobox-trigger-icon" class="pointer-events-none size-4 text-muted-foreground" />
</button>
