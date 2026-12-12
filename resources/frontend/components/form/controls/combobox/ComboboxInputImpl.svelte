<script lang="ts">
    /**
     * define import
     */
    import type { HTMLInputAttributes } from 'svelte/elements';

    import { getComboboxChipsContext, getComboboxContext, hasComboboxChipsContext, hasComboboxPopupContext } from '@/frontend/lib/form/controls/combobox/context';
    import { VISUALLY_HIDDEN } from '@/frontend/lib/form/controls/combobox/utils';

    /**
     * define types
     *
     * base-ui's Combobox.Input: the text field with the combobox role. The highlight is virtual
     * (aria-activedescendant), so focus never leaves it while the list is browsed. Used by ComboboxInput
     * (styled as an InputGroupInput) and ComboboxChipsInput.
     */
    interface Props extends Omit<HTMLInputAttributes, 'value'> {
        ref?: HTMLInputElement | null;
    }

    /**
     * define props
     */
    let {
        ref = $bindable(null),
        id: idProp,
        disabled: disabledProp = false,
        class: className,
        onmousedown,
        oninput,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();
    const chips = hasComboboxChipsContext() ? getComboboxChipsContext() : null;
    const insidePopup = hasComboboxPopupContext();

    /**
     * define variable
     */
    const disabled = $derived(combobox.disabled || !!disabledProp);
    const id = $derived(idProp ?? (insidePopup ? undefined : combobox.id));
    const activeDescendant = $derived(
        combobox.open && combobox.highlightedIndex !== null ? `${combobox.id}-${combobox.highlightedIndex}` : undefined,
    );

    /**
     * register as the combobox's input (base-ui's setInputElement); an input inside the popup starts empty
     * and takes the focus when the popup opens
     */
    function track(node: HTMLInputElement) {
        combobox.inputElement = node;
        combobox.inputInsidePopup = insidePopup;
        if (insidePopup) {
            if (combobox.inputValue !== '') combobox.setInputValue('', 'none');
            node.focus({ preventScroll: true });
        }
        return () => {
            if (combobox.inputElement === node) combobox.inputElement = null;
        };
    }

    /**
     * a mouse press opens the list (floating-ui's useClick with `mousedown-only`, no toggle)
     */
    function handleMouseDown(event: MouseEvent & { currentTarget: EventTarget & HTMLInputElement }) {
        onmousedown?.(event);
        if (event.defaultPrevented || disabled || event.button !== 0) return;
        if (combobox.openOnInputClick) combobox.setOpen(true, 'input-press');
    }

    /**
     * typing filters, opens the list and drops the highlight; emptying a single combobox clears its value
     */
    function handleInput(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        oninput?.(event);
        const text = event.currentTarget.value;
        const inputType = (event as unknown as InputEvent).inputType;
        const typed = !!inputType && inputType !== 'insertReplacementText';
        combobox.setInputValue(text, 'input-change', event);
        if (text === '' && !combobox.inputInsidePopup) {
            if (!combobox.multiple) combobox.setValue(null, 'input-clear');
            if (!combobox.openOnInputClick) combobox.setOpen(false, 'input-clear');
        }
        if (!combobox.readOnly && !disabled && text.trim() && typed) {
            combobox.setOpen(true, 'input-change');
            if (!combobox.autoHighlight) combobox.highlight(null);
        }
        if (combobox.open && combobox.highlightedIndex !== null && !combobox.autoHighlight) combobox.highlight(null);
    }

    /**
     * keyboard: Escape on a closed list clears the value, Backspace on an empty chips input removes the last
     * chip, ArrowLeft at the start moves to the chips, arrows and Enter drive the list
     */
    function handleKeyDown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLInputElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented || event.ctrlKey || event.shiftKey || event.altKey || event.metaKey) return;
        if (disabled || combobox.readOnly) {
            if (combobox.readOnly && event.key === 'Enter' && combobox.open && combobox.highlightedIndex !== null) {
                event.preventDefault();
                event.stopPropagation();
            }
            return;
        }
        const input = event.currentTarget;
        const selected = Array.isArray(combobox.value) ? combobox.value : null;
        if (event.key === 'Home' || event.key === 'End') {
            event.stopPropagation();
            return;
        }
        if (!combobox.mounted && event.key === 'Escape') {
            const wasClear = combobox.multiple ? !selected?.length : combobox.value === null;
            combobox.setInputValue('', 'escape-key');
            combobox.setValue(combobox.multiple ? [] : null, 'escape-key');
            if (!wasClear) event.stopPropagation();
            return;
        }
        if (chips && event.key === 'Backspace' && input.value === '' && selected?.length) {
            const index = chips.chips.length > 0 ? chips.chips.length - 1 : selected.length - 1;
            combobox.highlight(null);
            combobox.setValue(
                selected.filter((_, i) => i !== index),
                'none',
            );
            return;
        }
        if (chips && event.key === 'ArrowLeft' && (input.selectionStart ?? 0) === 0 && selected?.length) {
            event.preventDefault();
            chips.chips.at(-1)?.node.focus();
            return;
        }
        if (event.isComposing) return;
        combobox.navigate(event);
    }

    /**
     * the screen-reader dismiss button base-ui renders before the input while the list is open
     */
    function dismiss() {
        combobox.setOpen(false, 'close-press');
    }
</script>

{#if combobox.open && !insidePopup}
    <!-- svelte-ignore a11y_click_events_have_key_events, a11y_interactive_supports_focus -->
    <span role="button" aria-label="Dismiss" style={VISUALLY_HIDDEN} onclick={dismiss}></span>
{/if}
<input
    bind:this={ref}
    {id}
    type="text"
    role="combobox"
    autocomplete="off"
    spellcheck="false"
    autocorrect="off"
    autocapitalize="none"
    aria-expanded={combobox.open ? 'true' : 'false'}
    aria-haspopup="listbox"
    aria-controls={combobox.open ? combobox.listId : undefined}
    aria-autocomplete={combobox.readOnly ? 'none' : 'list'}
    aria-activedescendant={activeDescendant}
    aria-readonly={combobox.readOnly || undefined}
    aria-required={combobox.required || undefined}
    value={combobox.inputValue}
    {disabled}
    readonly={combobox.readOnly}
    data-popup-open={combobox.open ? '' : undefined}
    data-pressed={combobox.open ? '' : undefined}
    data-disabled={disabled ? '' : undefined}
    data-readonly={combobox.readOnly ? '' : undefined}
    data-popup-side={combobox.popupSide ?? undefined}
    data-list-empty={combobox.listEmpty ? '' : undefined}
    class={className}
    {...rest}
    onmousedown={handleMouseDown}
    oninput={handleInput}
    onkeydown={handleKeyDown}
    {@attach track}
/>
