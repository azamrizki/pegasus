<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * `orientation` stays unset by default, like shadcn: CSS treats a missing data-orientation as horizontal.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        orientation?: 'horizontal' | 'vertical';
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { orientation, ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} role="group" data-slot="button-group" data-orientation={orientation} class={['ui-button-group', className]} {...rest}>
    {@render children?.()}
</div>
