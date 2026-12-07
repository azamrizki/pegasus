<script lang="ts">
    /**
     * define import
     */
    import type { HTMLInputAttributes } from 'svelte/elements';

    import ComboboxInputImpl from './ComboboxInputImpl.svelte';

    /**
     * define types
     *
     * shadcn's ComboboxChipsInput: the combobox input placed among the chips.
     */
    interface Props extends Omit<HTMLInputAttributes, 'value' | 'children'> {
        ref?: HTMLInputElement | null;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<ComboboxInputImpl bind:ref data-slot="combobox-chip-input" class={['ui-combobox-chip-input', className]} {...rest} />
