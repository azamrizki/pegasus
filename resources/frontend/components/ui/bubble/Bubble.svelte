<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { BubbleAlign, BubbleVariant } from '@/frontend/types/components/ui/bubble';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        variant?: BubbleVariant;
        align?: BubbleAlign;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { variant = 'default', align = 'start', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="bubble" data-variant={variant} data-align={align} class={['ui-bubble', 'group/bubble', className]} {...rest}>
    {@render children?.()}
</div>
