<script lang="ts">
    /**
     * define import
     */
    import { Card, CardContent } from '@/frontend/components/ui/card';
    import { Autoplay, Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious } from '@/frontend/components/ui/carousel';

    /**
     * define variable
     */
    const plugin = Autoplay({ delay: 2000, stopOnInteraction: true });
    const slides = Array.from({ length: 5 }, (_, index) => index + 1);
</script>

<Carousel plugins={[plugin]} class="w-full max-w-xs" onmouseenter={() => plugin.stop()} onmouseleave={() => plugin.reset()}>
    <CarouselContent>
        {#each slides as slide (slide)}
            <CarouselItem>
                <div class="p-1">
                    <Card>
                        <CardContent class="flex aspect-square items-center justify-center p-6">
                            <span class="text-4xl font-semibold">{slide}</span>
                        </CardContent>
                    </Card>
                </div>
            </CarouselItem>
        {/each}
    </CarouselContent>
    <CarouselPrevious />
    <CarouselNext />
</Carousel>
