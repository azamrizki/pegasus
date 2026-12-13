<script lang="ts">
    /**
     * define import
     */
    import type { HTMLImgAttributes } from 'svelte/elements';
    import type { ImageLoadingStatus } from '@/frontend/lib/ui/avatar/context';

    import { untrack } from 'svelte';
    import { getAvatarContext } from '@/frontend/lib/ui/avatar/context';

    /**
     * define types
     */
    interface Props extends HTMLImgAttributes {
        ref?: HTMLImageElement | null;
        onLoadingStatusChange?: (status: ImageLoadingStatus) => void;
    }

    /**
     * define props
     */
    let { src, referrerpolicy, crossorigin, onLoadingStatusChange, ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define injection
     */
    const avatar = getAvatarContext();

    /**
     * define effect
     *
     * Like Radix, the image is preloaded off-DOM and the <img> only renders once it has loaded, so the
     * fallback never flashes a broken image. The status comes from the browser's load/error events, an
     * external source with no element to attach to yet, so an effect is the only place to listen for it.
     */
    $effect(() => {
        const image = new window.Image();
        if (referrerpolicy) image.referrerPolicy = referrerpolicy;
        if (typeof crossorigin === 'string') image.crossOrigin = crossorigin;
        image.onload = () => report('loaded');
        image.onerror = () => report('error');

        if (!src) {
            report('error');
        } else {
            image.src = src;
            report(image.complete && image.naturalWidth > 0 ? 'loaded' : 'loading');
        }

        return () => {
            image.onload = null;
            image.onerror = null;
        };
    });

    /**
     * publish a new loading status to the avatar root and the caller
     */
    function report(next: ImageLoadingStatus) {
        untrack(() => {
            avatar.setStatus(next);
            onLoadingStatusChange?.(next);
        });
    }
</script>

{#if avatar.status === 'loaded'}
    <img bind:this={ref} data-slot="avatar-image" class={['ui-avatar-image', className]} {src} {referrerpolicy} {crossorigin} {...rest} />
{/if}
