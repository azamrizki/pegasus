<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        orientation?: 'vertical' | 'horizontal' | 'responsive';
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { orientation = 'vertical', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} role="group" data-slot="field" data-orientation={orientation} class={['ui-field', 'group/field', className]} {...rest}>
    {@render children?.()}
</div>
