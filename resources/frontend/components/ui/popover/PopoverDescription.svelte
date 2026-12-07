<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLParagraphElement> {
        ref?: HTMLParagraphElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<p bind:this={ref} data-slot="popover-description" class={['ui-popover-description', className]} {...rest}>
    {@render children?.()}
</p>
