<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getComboboxGroupContext, hasComboboxGroupContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.GroupLabel: labels its ComboboxGroup (hidden from the accessibility tree itself).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { id: idProp, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const group = hasComboboxGroupContext() ? getComboboxGroupContext() : null;

    /**
     * define variable
     */
    const uid = $props.id();
    const id = $derived(idProp ?? uid);

    /**
     * label the group while mounted
     */
    function track() {
        const current = id;
        if (group) group.labelId = current;
        return () => {
            if (group && group.labelId === current) group.labelId = undefined;
        };
    }
</script>

<div bind:this={ref} {id} aria-hidden="true" data-slot="combobox-label" class={['ui-combobox-label', className]} {...rest} {@attach track}>
    {@render children?.()}
</div>
