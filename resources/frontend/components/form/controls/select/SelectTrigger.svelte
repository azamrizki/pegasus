<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import type { SelectTriggerSize } from '@/frontend/types/components/form/controls/select';

    import { Icon } from '@/frontend/components/ui/icon';

    import { getSelectContext } from '@/frontend/lib/form/controls/select/context';
    import { createTypeahead, findNextItem, shouldShowPlaceholder } from '@/frontend/lib/form/controls/select/typeahead';

    /**
     * define types
     */
    interface Props extends HTMLButtonAttributes {
        size?: SelectTriggerSize;
        ref?: HTMLButtonElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        size = 'default',
        disabled = false,
        ref = $bindable(null),
        class: className,
        children,
        onclick,
        onpointerdown,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const select = getSelectContext();

    /**
     * define variable
     *
     * Radix starts with 'touch' so a click that no pointerdown preceded (a <label>) opens too.
     */
    const OPEN_KEYS = [' ', 'Enter', 'ArrowUp', 'ArrowDown'];
    const isDisabled = $derived(select.disabled || !!disabled);
    let pointerType = 'touch';

    /** typeahead on the closed trigger selects the next matching item directly */
    const typeahead = createTypeahead((search) => {
        const enabledItems = select.items.filter((item) => !item.disabled);
        const currentItem = enabledItems.find((item) => item.value === select.value);
        const nextItem = findNextItem(enabledItems, search, currentItem);
        if (nextItem !== undefined) select.onUserSelect(nextItem.value);
    });

    /**
     * the trigger is the popper anchor and the element focus returns to
     */
    function track(node: HTMLElement) {
        select.trigger = node;
        const detach = select.popper.anchor(node);
        return () => {
            detach?.();
            if (select.trigger === node) select.trigger = null;
        };
    }

    /**
     * open the list and remember where the pointer went down
     */
    function handleOpen(event?: PointerEvent | MouseEvent) {
        if (!isDisabled) {
            select.setOpen(true);
            typeahead.reset();
        }
        if (event) select.triggerPointerDownPos = { x: Math.round(event.pageX), y: Math.round(event.pageY) };
    }

    /**
     * label clicks focus the trigger (Safari); touch and pen open on click
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (event.defaultPrevented) return;
        event.currentTarget.focus();
        if (pointerType !== 'mouse') handleOpen(event);
    }

    /**
     * the mouse opens on pointerdown, and keeps the focus off the trigger so the item can take it
     */
    function handlePointerDown(event: PointerEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onpointerdown?.(event);
        if (event.defaultPrevented) return;
        pointerType = event.pointerType;
        const target = event.target as HTMLElement;
        if (target.hasPointerCapture(event.pointerId)) target.releasePointerCapture(event.pointerId);
        if (event.button === 0 && !event.ctrlKey && event.pointerType === 'mouse') {
            handleOpen(event);
            event.preventDefault();
        }
    }

    /**
     * typeahead, then Space/Enter/ArrowUp/ArrowDown open
     */
    function handleKeyDown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented) return;
        const isTypingAhead = typeahead.search !== '';
        const isModifierKey = event.ctrlKey || event.altKey || event.metaKey;
        if (!isModifierKey && event.key.length === 1) {
            select.hasConsumerStoppedPropagation = event.cancelBubble;
            typeahead.handle(event.key);
        }
        if (isTypingAhead && event.key === ' ') return;
        if (OPEN_KEYS.includes(event.key)) {
            handleOpen();
            event.preventDefault();
        }
    }
</script>

<button
    bind:this={ref}
    type="button"
    role="combobox"
    aria-controls={select.open ? select.contentId : undefined}
    aria-expanded={select.open}
    aria-required={select.required}
    aria-autocomplete="none"
    dir={select.dir}
    data-state={select.open ? 'open' : 'closed'}
    disabled={isDisabled}
    data-disabled={isDisabled ? '' : undefined}
    data-placeholder={shouldShowPlaceholder(select.value) ? '' : undefined}
    data-slot="select-trigger"
    data-size={size}
    class={['ui-select-trigger', className]}
    {...rest}
    onclick={handleClick}
    onpointerdown={handlePointerDown}
    onkeydown={handleKeyDown}
    {@attach track}
>
    {@render children?.()}
    <Icon name="chevron-down" class="size-4 opacity-50" />
</button>
