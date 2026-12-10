<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLOptgroupAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLOptgroupAttributes {
        ref?: HTMLOptGroupElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<optgroup bind:this={ref} data-slot="native-select-optgroup" class={['ui-native-select-optgroup', className]} {...rest}>
    {@render children?.()}
</optgroup>
