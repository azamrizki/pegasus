<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLOptionAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLOptionAttributes {
        ref?: HTMLOptionElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<option bind:this={ref} data-slot="native-select-option" class={['ui-native-select-option', className]} {...rest}>
    {@render children?.()}
</option>
