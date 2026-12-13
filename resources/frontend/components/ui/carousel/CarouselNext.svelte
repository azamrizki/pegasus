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
    data-slot="carousel-next"
    data-orientation={carousel.orientation}
    {variant}
    {size}
    class={['ui-carousel-next', className]}
    disabled={!carousel.canScrollNext}
    onclick={carousel.scrollNext}
    {...rest}
>
    <Icon name="arrow-right" />
    <span class="sr-only">Next slide</span>
</Button>
