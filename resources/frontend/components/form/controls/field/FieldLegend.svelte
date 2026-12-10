<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLLegendElement> {
        variant?: 'legend' | 'label';
        ref?: HTMLLegendElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { variant = 'legend', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<legend bind:this={ref} data-slot="field-legend" data-variant={variant} class={['ui-field-legend', className]} {...rest}>
    {@render children?.()}
</legend>
