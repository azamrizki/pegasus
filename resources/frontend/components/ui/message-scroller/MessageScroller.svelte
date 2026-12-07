<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getMessageScrollerContext } from '@/frontend/components/core/message-scroller';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const scroller = getMessageScrollerContext();
</script>

<div
    bind:this={ref}
    data-slot="message-scroller"
    class={['ui-message-scroller', 'group/message-scroller', className]}
    {...rest}
    data-pending-scroll={scroller.pendingDefaultScroll ? '' : undefined}
    {@attach scroller.attachRoot}
>
    {@render children?.()}
</div>
