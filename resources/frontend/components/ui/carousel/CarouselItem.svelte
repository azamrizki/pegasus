<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getCarouselContext } from '@/frontend/lib/ui/carousel/context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const carousel = getCarouselContext();
</script>

<div
    bind:this={ref}
    role="group"
    aria-roledescription="slide"
    data-slot="carousel-item"
    data-orientation={carousel.orientation}
    class={['ui-carousel-item', className]}
    {...rest}
>
    {@render children?.()}
</div>
