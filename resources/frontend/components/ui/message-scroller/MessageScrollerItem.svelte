<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getMessageScrollerContext } from '@/frontend/components/core/message-scroller';

    /**
     * define types
     *
     * One transcript row: a message, marker, typing row, separator or load-more row.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        /** stable row id for scrollToMessage, visibility and prepend preservation */
        messageId?: string;
        /** marks a turn boundary that newly appended anchors and last-anchor restore use */
        scrollAnchor?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { messageId, scrollAnchor = false, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const scroller = getMessageScrollerContext();
</script>

<div
    bind:this={ref}
    data-slot="message-scroller-item"
    data-message-id={messageId}
    data-scroll-anchor={scrollAnchor ? 'true' : 'false'}
    class={['ui-message-scroller-item', className]}
    {...rest}
    {@attach (node) => (messageId ? scroller.registerMessage(messageId, node) : undefined)}
>
    {@render children?.()}
</div>
