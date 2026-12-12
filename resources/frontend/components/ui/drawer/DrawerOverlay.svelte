<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';

    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';
    import { lockScroll } from '@/frontend/lib/core/composables/useScrollLock';

    import { getDrawerContext } from '@/frontend/lib/ui/drawer/context';

    /**
     * define types
     *
     * vaul's Drawer.Overlay: a Radix Dialog.Overlay (modal only) that the drag fades, and that ends a drag
     * released over it.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        forceMount?: boolean;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { forceMount = false, ref = $bindable(null), class: className, onmouseup, ...rest }: Props = $props();

    /**
     * define injection
     */
    const drawer = getDrawerContext();

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || drawer.open);

    /**
     * define variable
     *
     * See DrawerContent: `animate` is re-read only when `open` changes.
     */
    const animate = $derived.by(() => {
        void drawer.open;
        return drawer.shouldAnimate;
    });

    /**
     * register the element as the one the drag fades
     */
    const track: Attachment<HTMLElement> = (node) => {
        drawer.overlay = node;
        return () => {
            if (drawer.overlay === node) drawer.overlay = null;
        };
    };

    /**
     * a drag released over the overlay still ends
     */
    function handleMouseUp(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onmouseup?.(event);
        drawer.onRelease(event);
    }
</script>

{#if drawer.modal && presence.isPresent}
    <div
        bind:this={ref}
        data-slot="drawer-overlay"
        data-state={drawer.open ? 'open' : 'closed'}
        data-vaul-overlay=""
        data-vaul-snap-points="false"
        data-vaul-snap-points-overlay={drawer.open ? 'true' : 'false'}
        data-vaul-animate={animate ? 'true' : 'false'}
        class={['ui-drawer-overlay', className]}
        style="pointer-events: auto;"
        {...rest}
        onmouseup={handleMouseUp}
        {@attach track}
        {@attach presence.attach}
        {@attach () => lockScroll()}
    ></div>
{/if}
