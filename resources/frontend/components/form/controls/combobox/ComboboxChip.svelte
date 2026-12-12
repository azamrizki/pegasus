<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { ComboboxChipRecord } from '@/frontend/lib/form/controls/combobox/context';

    import { tick } from 'svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';

    import { getComboboxChipsContext, getComboboxContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.Chip + ChipRemove (an icon-xs ghost Button). The chip at position N stands for the
     * N-th selected value. Arrow keys move between chips, Backspace/Delete remove one.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        showRemove?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { showRemove = true, ref = $bindable(null), class: className, children, onkeydown, ...rest }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();
    const chips = getComboboxChipsContext();

    /**
     * define variable
     */
    let record = $state.raw<ComboboxChipRecord | null>(null);
    const index = $derived(record ? chips.chips.indexOf(record) : -1);
    const selected = $derived(Array.isArray(combobox.value) ? combobox.value : []);

    /**
     * register with the chips container
     */
    function track(node: HTMLDivElement) {
        const entry: ComboboxChipRecord = { node };
        record = entry;
        const unregister = chips.register(entry);
        return () => {
            unregister();
            if (record === entry) record = null;
        };
    }

    /**
     * remove this chip's value from the selection
     */
    function remove(reason: 'chip-remove-press' | 'none') {
        const removed = selected[index];
        const active = combobox.highlightedIndex;
        if (active !== null && combobox.items[active] && Object.is(combobox.items[active].value, removed)) {
            combobox.highlight(null);
        }
        combobox.setValue(
            selected.filter((_, i) => i !== index),
            reason,
        );
    }

    /**
     * base-ui's chip keyboard: arrows move between chips (past the ends back to the input), Backspace/Delete
     * remove the chip, ArrowDown/ArrowUp open the list, typing goes to the input
     */
    async function handleKeyDown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented || combobox.disabled || combobox.readOnly) return;
        let next: number | undefined = index;
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            next = index > 0 ? index - 1 : undefined;
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            next = index < chips.chips.length - 1 ? index + 1 : undefined;
        } else if (event.key === 'Backspace' || event.key === 'Delete') {
            event.preventDefault();
            event.stopPropagation();
            const after = index >= selected.length - 1 ? selected.length - 2 : index;
            next = after >= 0 ? after : undefined;
            combobox.highlight(null);
            remove('none');
            await tick();
        } else if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            event.stopPropagation();
            next = undefined;
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            event.stopPropagation();
            combobox.setOpen(true, 'list-navigation');
            await tick();
            next = undefined;
        } else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
            next = undefined;
        }
        if (next === undefined) combobox.inputElement?.focus();
        else chips.chips[next]?.node.focus();
    }

    /**
     * the remove button keeps the focus where it is
     */
    function preventFocus(event: MouseEvent) {
        event.preventDefault();
    }

    /**
     * remove the chip and focus the input
     */
    function handleRemove(event: MouseEvent) {
        event.stopPropagation();
        if (combobox.disabled || combobox.readOnly) return;
        remove('chip-remove-press');
        combobox.inputElement?.focus();
    }

    /**
     * Enter/Space on the remove button
     */
    function handleRemoveKey(event: KeyboardEvent) {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();
        event.stopPropagation();
        if (combobox.disabled || combobox.readOnly) return;
        remove('chip-remove-press');
        combobox.inputElement?.focus();
    }
</script>

<!-- svelte-ignore a11y_no_static_element_interactions, a11y_no_noninteractive_tabindex -->
<div
    bind:this={ref}
    tabindex="-1"
    aria-disabled={combobox.disabled || undefined}
    aria-readonly={combobox.readOnly || undefined}
    data-disabled={combobox.disabled ? '' : undefined}
    data-slot="combobox-chip"
    class={['ui-combobox-chip', className]}
    {...rest}
    onkeydown={handleKeyDown}
    {@attach track}
>
    {@render children?.()}
    {#if showRemove}
        <Button
            variant="ghost"
            size="icon-xs"
            type="button"
            data-slot="combobox-chip-remove"
            tabindex={-1}
            disabled={combobox.disabled || combobox.readOnly}
            data-disabled={combobox.disabled ? '' : undefined}
            class="ui-combobox-chip-remove"
            onmousedown={preventFocus}
            onclick={handleRemove}
            onkeydown={handleRemoveKey}
        >
            <Icon name="x" class="pointer-events-none" />
        </Button>
    {/if}
</div>
