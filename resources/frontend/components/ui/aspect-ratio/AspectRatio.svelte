<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * Radix AspectRatio markup: a relative wrapper whose bottom padding is 100 / ratio percent of its
     * width, with the content absolutely filling it.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ratio?: number;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ratio = 1, ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div data-radix-aspect-ratio-wrapper="" class="ui-aspect-ratio-wrapper" style:--ratio={ratio}>
    <div bind:this={ref} data-slot="aspect-ratio" class={['ui-aspect-ratio', className]} {...rest}>
        {@render children?.()}
    </div>
</div>
