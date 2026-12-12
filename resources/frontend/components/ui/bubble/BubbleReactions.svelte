<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { BubbleAlign, BubbleReactionsSide } from '@/frontend/types/components/ui/bubble';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        side?: BubbleReactionsSide;
        align?: BubbleAlign;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { side = 'bottom', align = 'end', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="bubble-reactions" data-align={align} data-side={side} class={['ui-bubble-reactions', className]} {...rest}>
    {@render children?.()}
</div>
