<script lang="ts">
    /**
     * define import
     */
    import { AspectRatio } from '@/frontend/components/ui/aspect-ratio';
</script>

<AspectRatio ratio={16 / 9} class="rounded-lg bg-muted">
    <!-- svelte-ignore a11y_img_redundant_alt -->
    <img
        src="https://images.unsplash.com/photo-1588345921523-c2dcdb7f1dcd?w=800&dpr=2&q=80"
        alt="Photo by Drew Beamer"
        class="absolute inset-0 h-full w-full rounded-lg object-cover dark:brightness-[0.2] dark:grayscale"
    />
</AspectRatio>
