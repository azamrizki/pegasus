<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { SelectItemRecord } from '@/frontend/lib/form/controls/select/context';

    import { untrack } from 'svelte';
    import { Icon } from '@/frontend/components/ui/icon';

    import { getSelectContentContext, getSelectContext } from '@/frontend/lib/form/controls/select/context';

    /**
     * define types
     *
     * shadcn's SelectItem: Radix's Item with its ItemIndicator (a check while selected) and ItemText. The
     * item text (`children`) is also what the trigger's SelectValue shows when this item is selected.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        value: string;
        disabled?: boolean;
        textValue?: string;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        value,
        disabled = false,
        textValue,
        ref = $bindable(null),
        class: className,
        children,
        onfocus,
        onblur,
        onclick,
        onpointerup,
        onpointerdown,
        onpointermove,
        onpointerleave,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const select = getSelectContext();
    const content = getSelectContentContext();

    /**
     * define variable
     *
     * Radix starts the pointer type at 'touch', so a click without a pointerdown before it selects.
     */
    const SELECTION_KEYS = [' ', 'Enter'];
    const textId = $props.id();
    let isFocused = $state(false);
    let textNode = $state.raw<HTMLSpanElement | null>(null);
    let textContent = $state('');
    let measuredTextValue = $state('');
    let pointerType = 'touch';

    const isSelected = $derived(select.value === value);

    /**
     * add the item to the select's collection
     */
    function track(node: HTMLDivElement) {
        const record: SelectItemRecord = {
            get value() {
                return value;
            },
            get disabled() {
                return disabled;
            },
            get textValue() {
                return textValue ?? measuredTextValue;
            },
            get textContent() {
                return textContent;
            },
            get text() {
                return children;
            },
            node,
            get textNode() {
                return textNode;
            },
        };
        return select.register(record);
    }

    /**
     * the item text: measured for typeahead and the native option, and lined up with the trigger value
     */
    function trackText(node: HTMLSpanElement) {
        const text = node.textContent ?? '';
        textNode = node;
        textContent = text;
        if (!untrack(() => measuredTextValue)) measuredTextValue = text.trim();
        return () => {
            if (textNode === node) textNode = null;
        };
    }

    /**
     * choose this item and close
     */
    function handleSelect(event: Event) {
        select.hasConsumerStoppedPropagation = event.cancelBubble;
        select.onUserSelect(value);
        select.setOpen(false);
    }

    /**
     * the highlight follows focus
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onfocus?.(event);
        if (!event.defaultPrevented) isFocused = true;
    }

    /**
     * the highlight follows focus
     */
    function handleBlur(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onblur?.(event);
        if (!event.defaultPrevented) isFocused = false;
    }

    /**
     * touch and pen select on click
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onclick?.(event);
        if (event.defaultPrevented || disabled) return;
        if (pointerType !== 'mouse') handleSelect(event);
    }

    /**
     * the mouse selects on pointerup, so press, move through the list and release works
     */
    function handlePointerUp(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerup?.(event);
        if (event.defaultPrevented || disabled) return;
        if (pointerType === 'mouse') handleSelect(event);
    }

    /**
     * remember the pointer type
     */
    function handlePointerDown(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerdown?.(event);
        if (!event.defaultPrevented) pointerType = event.pointerType;
    }

    /**
     * the mouse focuses (highlights) the item under it; a disabled item gives the focus back to the content
     */
    function handlePointerMove(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointermove?.(event);
        if (event.defaultPrevented) return;
        pointerType = event.pointerType;
        if (disabled) content.onItemLeave();
        else if (pointerType === 'mouse') event.currentTarget.focus({ preventScroll: true });
    }

    /**
     * leaving the focused item takes the highlight off it
     */
    function handlePointerLeave(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerleave?.(event);
        if (!event.defaultPrevented && event.currentTarget === document.activeElement) content.onItemLeave();
    }

    /**
     * Enter and Space select (Space types ahead while a search is running)
     */
    function handleKeyDown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented || disabled || event.target !== event.currentTarget) return;
        if (content.search !== '' && event.key === ' ') return;
        if (SELECTION_KEYS.includes(event.key)) handleSelect(event);
        if (event.key === ' ') event.preventDefault();
    }
</script>

<div
    bind:this={ref}
    role="option"
    aria-labelledby={textId}
    data-highlighted={isFocused ? '' : undefined}
    aria-selected={isSelected && isFocused}
    data-state={isSelected ? 'checked' : 'unchecked'}
    aria-disabled={disabled || undefined}
    data-disabled={disabled ? '' : undefined}
    tabindex={disabled ? undefined : -1}
    data-slot="select-item"
    class={['ui-select-item', className]}
    {...rest}
    onfocus={handleFocus}
    onblur={handleBlur}
    onclick={handleClick}
    onpointerup={handlePointerUp}
    onpointerdown={handlePointerDown}
    onpointermove={handlePointerMove}
    onpointerleave={handlePointerLeave}
    onkeydown={handleKeyDown}
    {@attach track}
>
    <span data-slot="select-item-indicator" class="ui-select-item-indicator">
        {#if isSelected}
            <span aria-hidden="true"><Icon name="check" class="size-4" /></span>
        {/if}
    </span>
    <span id={textId} {@attach trackText}>{@render children?.()}</span>
</div>
