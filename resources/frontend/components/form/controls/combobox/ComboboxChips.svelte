<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { ComboboxChipRecord } from '@/frontend/lib/form/controls/combobox/context';

    import { untrack } from 'svelte';

    import { getComboboxContext, setComboboxChipsContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.Chips: the box holding the chips and the ComboboxChipsInput of a multiple combobox.
     * Pressing its empty area focuses the input and opens the list. Bind `ref` to use it as the popup anchor.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, onmousedown, ...rest }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();

    /**
     * define variable
     */
    let chips = $state.raw<ComboboxChipRecord[]>([]);
    const hasChips = $derived(Array.isArray(combobox.value) && combobox.value.length > 0);

    setComboboxChipsContext({
        get chips() {
            return chips;
        },
        register(record) {
            chips = [...untrack(() => chips), record].sort((a, b) =>
                a.node.compareDocumentPosition(b.node) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1,
            );
            return () => {
                chips = untrack(() => chips).filter((chip) => chip !== record);
            };
        },
    });

    /**
     * register as the chips container (pressing it is not an outside press)
     */
    function track(node: HTMLDivElement) {
        combobox.chipsElement = node;
        return () => {
            if (combobox.chipsElement === node) combobox.chipsElement = null;
        };
    }

    /**
     * base-ui's handleInputPress: a press on the container (not on a chip button or the input) focuses the
     * input and opens the list
     */
    function handleMouseDown(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onmousedown?.(event);
        const target = event.target as HTMLElement | null;
        if (event.defaultPrevented) return;
        if (target !== event.currentTarget && target?.closest('button, input, select, textarea, a[href], [role="button"]')) return;
        event.preventDefault();
        if (combobox.disabled) return;
        combobox.inputElement?.focus();
        if (combobox.openOnInputClick) combobox.setOpen(true, 'input-press');
    }
</script>

<div
    bind:this={ref}
    role={hasChips ? 'toolbar' : undefined}
    data-slot="combobox-chips"
    class={['ui-combobox-chips', className]}
    {...rest}
    onmousedown={handleMouseDown}
    {@attach track}
>
    {@render children?.()}
</div>
