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
        /** keep the first visible messageId row stable when rows are prepended */
        preserveScrollOnPrepend?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        preserveScrollOnPrepend = true,
        role = 'region',
        'aria-label': ariaLabel = 'Messages',
        tabindex = 0,
        onscroll,
        onwheel,
        ontouchmove,
        onkeydown,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const scroller = getMessageScrollerContext();

    /**
     * define effect
     */
    $effect(() => {
        scroller.preserveScrollOnPrepend = preserveScrollOnPrepend;
    });

    /**
     * publish the new position after the consumer's handler
     */
    function handleScroll(event: UIEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        scroller.handleScroll();
        onscroll?.(event);
    }

    /**
     * a wheel gesture is scroll intent
     */
    function handleWheel(event: WheelEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        scroller.handleUserScrollIntent();
        onwheel?.(event);
    }

    /**
     * a touch drag is scroll intent
     */
    function handleTouchMove(event: TouchEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        scroller.handleUserScrollIntent();
        ontouchmove?.(event);
    }

    /**
     * a scroll key is scroll intent
     */
    function handleKeyDown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        scroller.handleKeyDown(event);
        onkeydown?.(event);
    }
</script>

<!-- svelte-ignore a11y_no_noninteractive_tabindex -->
<div
    bind:this={ref}
    data-slot="message-scroller-viewport"
    {role}
    aria-label={ariaLabel}
    {tabindex}
    onkeydown={handleKeyDown}
    onscroll={handleScroll}
    ontouchmove={handleTouchMove}
    onwheel={handleWheel}
    class={['ui-message-scroller-viewport', className]}
    {...rest}
    data-pending-scroll={scroller.pendingDefaultScroll ? '' : undefined}
    {@attach scroller.attachViewport}
>
    {@render children?.()}
</div>
