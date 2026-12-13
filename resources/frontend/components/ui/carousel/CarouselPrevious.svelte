<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { getCarouselContext } from '@/frontend/lib/ui/carousel/context';

    /**
     * define types
     */
    type Props = ComponentProps<typeof Button>;

    /**
     * define props
     */
    let { variant = 'outline', size = 'icon', ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define injection
     */
    const carousel = getCarouselContext();
</script>

<Button
    bind:ref
    data-slot="carousel-previous"
    data-orientation={carousel.orientation}
    {variant}
    {size}
    class={['ui-carousel-previous', className]}
    disabled={!carousel.canScrollPrev}
    onclick={carousel.scrollPrev}
    {...rest}
>
    <Icon name="arrow-left" />
    <span class="sr-only">Previous slide</span>
</Button>
