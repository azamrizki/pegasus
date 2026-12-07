<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ClassValue, HTMLAttributes } from 'svelte/elements';

    import { getMessageScrollerContext } from '@/frontend/components/core/message-scroller';

    /**
     * define types
     *
     * Every direct child should be a MessageScrollerItem. The last child is the tail spacer the scroller
     * grows to let an anchored turn reach the top of the viewport.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        /** class for the internal tail spacer */
        spacerClass?: ClassValue;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { spacerClass, role = 'log', 'aria-relevant': ariaRelevant = 'additions', ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const scroller = getMessageScrollerContext();
</script>

<div
    bind:this={ref}
    data-slot="message-scroller-content"
    {role}
    aria-relevant={ariaRelevant}
    class={['ui-message-scroller-content', className]}
    {...rest}
    {@attach scroller.attachContent}
>
    {@render children?.()}
    <div aria-hidden="true" data-message-scroller-spacer="" hidden class={spacerClass}></div>
</div>
