<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { ComboboxItemRecord } from '@/frontend/lib/form/controls/combobox/context';

    import { Icon } from '@/frontend/components/ui/icon';

    import { getComboboxContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.Item (role="option") with shadcn's check indicator. The highlight is virtual: the
     * pointer moves it on hover, the keyboard from the input; pressing never moves the focus.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        value?: unknown;
        disabled?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        value = null,
        disabled: disabledProp = false,
        ref = $bindable(null),
        class: className,
        children,
        onclick,
        onmousemove,
        onpointerleave,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();

    /**
     * define variable
     */
    let record = $state.raw<ComboboxItemRecord | null>(null);
    const index = $derived(record ? combobox.items.indexOf(record) : -1);
    const disabled = $derived(combobox.disabled || disabledProp);
    const highlighted = $derived(index !== -1 && combobox.highlightedIndex === index);
    const selected = $derived(combobox.isSelected(value));

    /**
     * register with the root, which orders the items by document position
     */
    function track(node: HTMLDivElement) {
        const entry: ComboboxItemRecord = {
            node,
            get value() {
                return value;
            },
            get disabled() {
                return disabled;
            },
        };
        record = entry;
        const unregister = combobox.register(entry);
        return () => {
            unregister();
            if (record === entry) record = null;
        };
    }

    /**
     * keep the focus in the input, and remember where the press started
     */
    function handlePointerDown(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        if (event.isPrimary) combobox.pointerDownItem = event.currentTarget;
        event.preventDefault();
    }

    /**
     * pick the item
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onclick?.(event);
        if (event.defaultPrevented || disabled || combobox.readOnly) return;
        combobox.select(value);
    }

    /**
     * a press that started outside the item (drag from the input) selects on release
     */
    function handleMouseUp(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        const startedHere = combobox.pointerDownItem === event.currentTarget;
        combobox.pointerDownItem = null;
        if (disabled || combobox.readOnly || event.button !== 0 || startedHere || !highlighted) return;
        combobox.select(value);
    }

    /**
     * the pointer highlights the item it moves over
     */
    function handleMouseMove(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onmousemove?.(event);
        if (combobox.highlightItemOnHover && !highlighted && index !== -1) combobox.highlight(index);
    }

    /**
     * leaving the item drops the highlight
     */
    function handlePointerLeave(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerleave?.(event);
        if (combobox.highlightItemOnHover && highlighted) combobox.highlight(null);
    }
</script>

<div
    bind:this={ref}
    id={index !== -1 ? `${combobox.id}-${index}` : undefined}
    role="option"
    aria-selected={selected}
    aria-disabled={disabled || undefined}
    data-slot="combobox-item"
    data-highlighted={highlighted ? '' : undefined}
    data-selected={selected ? '' : undefined}
    data-disabled={disabled ? '' : undefined}
    class={['ui-combobox-item', className]}
    {...rest}
    onpointerdowncapture={handlePointerDown}
    onmousedown={(event) => event.preventDefault()}
    onclick={handleClick}
    onmouseup={handleMouseUp}
    onmousemove={handleMouseMove}
    onpointerleave={handlePointerLeave}
    {@attach track}
>
    {@render children?.()}
    {#if selected}
        <span aria-hidden="true" data-slot="combobox-item-indicator" class="ui-combobox-item-indicator">
            <Icon name="check" class="pointer-events-none size-4 pointer-coarse:size-5" />
        </span>
    {/if}
</div>
