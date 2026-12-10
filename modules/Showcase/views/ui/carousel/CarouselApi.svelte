<script lang="ts">
    /**
     * define import
     */
    import type { CarouselApi } from '@/frontend/components/ui/carousel';

    import { Card, CardContent } from '@/frontend/components/ui/card';
    import { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious } from '@/frontend/components/ui/carousel';

    /**
     * define variable
     */
    let current = $state(0);
    let count = $state(0);
    const slides = Array.from({ length: 5 }, (_, index) => index + 1);

    /**
     * read the snap count and follow the selected snap
     */
    function setApi(api: CarouselApi) {
        count = api.scrollSnapList().length;
        current = api.selectedScrollSnap() + 1;
        api.on('select', () => {
            current = api.selectedScrollSnap() + 1;
        });
    }
</script>

<div class="mx-auto max-w-xs">
    <Carousel {setApi} class="w-full max-w-xs">
        <CarouselContent>
            {#each slides as slide (slide)}
                <CarouselItem>
                    <Card>
                        <CardContent class="flex aspect-square items-center justify-center p-6">
                            <span class="text-4xl font-semibold">{slide}</span>
                        </CardContent>
                    </Card>
                </CarouselItem>
            {/each}
        </CarouselContent>
        <CarouselPrevious />
        <CarouselNext />
    </Carousel>
    <div class="py-2 text-center text-sm text-muted-foreground">
        Slide {current} of {count}
    </div>
</div>
