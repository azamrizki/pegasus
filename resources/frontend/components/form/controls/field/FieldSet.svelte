<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLFieldsetAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLFieldsetAttributes {
        ref?: HTMLFieldSetElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<fieldset bind:this={ref} data-slot="field-set" class={['ui-field-set', className]} {...rest}>
    {@render children?.()}
</fieldset>
