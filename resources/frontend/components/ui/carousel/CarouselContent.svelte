<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getCarouselContext } from '@/frontend/lib/ui/carousel/context';

    /**
     * define types
     *
     * The outer element is embla's viewport; `class`, `ref` and the other attributes go on the inner, translated
     * container, like shadcn's CarouselContent.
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

<div class="ui-carousel-content" data-slot="carousel-content" {@attach carousel.carouselRef}>
    <div bind:this={ref} data-orientation={carousel.orientation} class={['ui-carousel-container', className]} {...rest}>
        {@render children?.()}
    </div>
</div>
