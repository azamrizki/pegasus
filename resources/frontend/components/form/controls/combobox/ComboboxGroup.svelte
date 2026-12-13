<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { setComboboxGroupContext } from '@/frontend/lib/form/controls/combobox/context';

    /**
     * define types
     *
     * base-ui's Combobox.Group: `items` are the group's filtered items, rendered by a ComboboxCollection inside.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        items?: readonly unknown[];
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { items, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define variable
     */
    let labelId = $state<string | undefined>(undefined);

    /**
     * define injection
     */
    setComboboxGroupContext({
        get items() {
            return items;
        },
        get labelId() {
            return labelId;
        },
        set labelId(id) {
            labelId = id;
        },
    });
</script>

<div bind:this={ref} role="group" aria-labelledby={labelId} data-slot="combobox-group" class={className} {...rest}>
    {@render children?.()}
</div>
