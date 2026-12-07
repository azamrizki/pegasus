<script lang="ts">
    /**
     * define import
     */
    import { Card, CardContent } from '@/frontend/components/ui/card';
    import { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious } from '@/frontend/components/ui/carousel';

    /**
     * define variable
     */
    const slides = Array.from({ length: 5 }, (_, index) => index + 1);
</script>

<Carousel class="w-full max-w-sm">
    <CarouselContent class="-ml-1">
        {#each slides as slide (slide)}
            <CarouselItem class="pl-1 md:basis-1/2 lg:basis-1/3">
                <div class="p-1">
                    <Card>
                        <CardContent class="flex aspect-square items-center justify-center p-6">
                            <span class="text-2xl font-semibold">{slide}</span>
                        </CardContent>
                    </Card>
                </div>
            </CarouselItem>
        {/each}
    </CarouselContent>
    <CarouselPrevious />
    <CarouselNext />
</Carousel>
