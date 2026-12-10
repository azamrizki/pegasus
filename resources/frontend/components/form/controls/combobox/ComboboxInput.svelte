<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLInputAttributes } from 'svelte/elements';

    import { InputGroup, InputGroupAddon } from '@/frontend/components/form/controls/input-group';

    import ComboboxClear from './ComboboxClear.svelte';
    import ComboboxInputImpl from './ComboboxInputImpl.svelte';
    import ComboboxTrigger from './ComboboxTrigger.svelte';

    /**
     * define types
     *
     * shadcn's ComboboxInput: an InputGroup holding the combobox input (styled as InputGroupInput), the
     * trigger (an icon-xs ghost InputGroupButton, hidden while a clear button is shown) and the clear button.
     * `class` goes to the InputGroup, every other attribute to the input.
     */
    interface Props extends Omit<HTMLInputAttributes, 'value' | 'children'> {
        showTrigger?: boolean;
        showClear?: boolean;
        ref?: HTMLInputElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { showTrigger = true, showClear = false, disabled = false, ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<InputGroup class={['ui-combobox-input', className]}>
    <ComboboxInputImpl bind:ref data-slot="input-group-control" class="ui-input ui-input-group-input" {disabled} {...rest} />
    <InputGroupAddon align="inline-end">
        {#if showTrigger}
            <ComboboxTrigger
                data-slot="input-group-button"
                data-variant="ghost"
                data-size="icon-xs"
                class="ui-button ui-input-group-button ui-combobox-input-trigger"
                disabled={!!disabled}
            />
        {/if}
        {#if showClear}
            <ComboboxClear disabled={!!disabled} />
        {/if}
    </InputGroupAddon>
    {@render children?.()}
</InputGroup>
