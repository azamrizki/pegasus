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

<Carousel opts={{ align: 'start' }} orientation="vertical" class="w-full max-w-xs">
    <CarouselContent class="-mt-1 h-[200px]">
        {#each slides as slide (slide)}
            <CarouselItem class="pt-1 md:basis-1/2">
                <div class="p-1">
                    <Card>
                        <CardContent class="flex items-center justify-center p-6">
                            <span class="text-3xl font-semibold">{slide}</span>
                        </CardContent>
                    </Card>
                </div>
            </CarouselItem>
        {/each}
    </CarouselContent>
    <CarouselPrevious />
    <CarouselNext />
</Carousel>
