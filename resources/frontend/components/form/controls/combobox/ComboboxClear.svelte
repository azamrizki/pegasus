<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroupButton } from '@/frontend/components/form/controls/input-group';

    import { getComboboxContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.Clear rendered as shadcn's icon-xs ghost InputGroupButton. It is only rendered while
     * there is something to clear (a selection), and never takes the focus.
     */
    type Props = ComponentProps<typeof InputGroupButton>;
    type ButtonMouseEvent = MouseEvent & { currentTarget: EventTarget & HTMLButtonElement & HTMLAnchorElement };

    /**
     * define props
     */
    let { disabled: disabledProp = false, ref = $bindable(null), class: className, onclick, onmousedown, ...rest }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();

    /**
     * define variable
     */
    const disabled = $derived(combobox.disabled || !!disabledProp);
    const visible = $derived(
        combobox.multiple ? Array.isArray(combobox.value) && combobox.value.length > 0 : combobox.value != null,
    );

    /**
     * register as the clear button (pressing it is not an outside press)
     */
    function track(node: HTMLElement) {
        combobox.clearElement = node;
        return () => {
            if (combobox.clearElement === node) combobox.clearElement = null;
        };
    }

    /**
     * keep the focus in the input
     */
    function handleMouseDown(event: MouseEvent) {
        onmousedown?.(event as ButtonMouseEvent);
        event.preventDefault();
    }

    /**
     * empty the input and the selection, then focus the input
     */
    function handleClick(event: MouseEvent) {
        onclick?.(event as ButtonMouseEvent);
        if (event.defaultPrevented || disabled || combobox.readOnly) return;
        combobox.setInputValue('', 'clear-press');
        combobox.setValue(combobox.multiple ? [] : null, 'clear-press');
        combobox.highlight(null);
        combobox.inputElement?.focus();
    }
</script>

{#if visible}
    <InputGroupButton
        bind:ref
        variant="ghost"
        size="icon-xs"
        data-slot="combobox-clear"
        tabindex={-1}
        data-visible=""
        data-popup-open={combobox.open ? '' : undefined}
        data-disabled={disabled ? '' : undefined}
        class={className}
        {disabled}
        {...rest}
        onmousedown={handleMouseDown}
        onclick={handleClick}
        {@attach track}
    >
        <Icon name="x" class="pointer-events-none" />
    </InputGroupButton>
{/if}
