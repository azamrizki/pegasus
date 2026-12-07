<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { createAttachmentKey } from 'svelte/attachments';
    import { getDialogContext } from '@/frontend/components/ui/dialog/context';

    /**
     * define types
     *
     * `child` replaces Radix's `asChild`; its props carry an attachment that registers the element as the
     * focus-return target.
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
    const dialog = getDialogContext();

    /**
     * define variable
     */
    const track: Attachment<HTMLElement> = (node) => {
        dialog.trigger = node;
        return () => {
            if (dialog.trigger === node) dialog.trigger = null;
        };
    };

    /** one key for the component's lifetime, so the attachment isn't re-run on every state change */
    const trackKey = createAttachmentKey();

    const triggerProps = $derived({
        'data-slot': 'alert-dialog-trigger',
        ...rest,
        'type': 'button',
        'aria-haspopup': 'dialog',
        'aria-expanded': dialog.open,
        'aria-controls': dialog.contentId,
        'data-state': dialog.open ? 'open' : 'closed',
        'onclick': handleClick,
        [trackKey]: track,
    } as HTMLButtonAttributes);

    /**
     * toggle the dialog after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (!event.defaultPrevented) dialog.setOpen(!dialog.open);
    }
</script>

{#if child}
    {@render child({ props: triggerProps as Record<string, unknown> })}
{:else}
    <button bind:this={ref} {...triggerProps} class={['ui-alert-dialog-trigger', className]}>
        {@render children?.()}
    </button>
{/if}
