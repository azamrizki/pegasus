<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { createAttachmentKey } from 'svelte/attachments';

    import { getPopoverContext } from '@/frontend/lib/ui/popover/context';

    /**
     * define types
     *
     * `child` replaces Radix's `asChild` (shadcn wraps a Button). Its props carry an attachment, so the child
     * element still becomes the anchor and the focus-return target when it spreads them.
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, child, children, onclick, ...rest }: Props = $props();

    /**
     * define injection
     */
    const popover = getPopoverContext();

    /**
     * define variable
     */
    const track: Attachment<HTMLElement> = (node) => {
        popover.trigger = node;
        const detach = popover.hasCustomAnchor ? undefined : popover.popper.anchor(node);
        return () => {
            detach?.();
            if (popover.trigger === node) popover.trigger = null;
        };
    };

    /** one key for the component's lifetime, so the attachment isn't re-run on every state change */
    const trackKey = createAttachmentKey();

    const triggerProps = $derived({
        'data-slot': 'popover-trigger',
        ...rest,
        'type': 'button',
        'aria-haspopup': 'dialog',
        'aria-expanded': popover.open,
        'aria-controls': popover.contentId,
        'data-state': popover.open ? 'open' : 'closed',
        'onclick': handleClick,
        [trackKey]: track,
    } as HTMLButtonAttributes);

    /**
     * toggle the popover after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (!event.defaultPrevented) popover.setOpen(!popover.open);
    }
</script>

{#if child}
    {@render child({ props: triggerProps as Record<string, unknown> })}
{:else}
    <button bind:this={ref} {...triggerProps} class={['ui-popover-trigger', className]}>
        {@render children?.()}
    </button>
{/if}
