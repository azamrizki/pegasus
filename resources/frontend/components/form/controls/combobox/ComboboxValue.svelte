<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { getComboboxContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.Value: renders no element. `children` receives the selected value (an array when
     * `multiple`); without it the selected label(s) or the `placeholder` show.
     */
    interface Props {
        placeholder?: string;
        children?: Snippet<[value: unknown]>;
    }

    /**
     * define props
     */
    let { placeholder, children }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();

    /**
     * define variable
     */
    const text = $derived(
        Array.isArray(combobox.value) && combobox.multiple
            ? combobox.value.map((item) => combobox.label(item)).join(', ')
            : combobox.label(combobox.value),
    );
</script>

{#if children}
    {@render children(combobox.value)}
{:else if !combobox.hasSelectedValue && placeholder != null}
    {placeholder}
{:else}
    {text}
{/if}
