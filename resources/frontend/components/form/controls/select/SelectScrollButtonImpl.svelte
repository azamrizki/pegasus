<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getSelectContentContext, getSelectContext } from '@/frontend/lib/form/controls/select/context';

    /**
     * define types
     *
     * Radix's SelectScrollButtonImpl: hovering (or pressing) it scrolls the viewport every 50ms.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        onAutoScroll: () => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        onAutoScroll,
        ref = $bindable(null),
        style: consumerStyle,
        onpointerdown,
        onpointermove,
        onpointerleave,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const select = getSelectContext();
    const content = getSelectContentContext();

    /**
     * define variable
     */
    let timer: number | null = null;

    /**
     * stop auto-scrolling
     */
    function clearTimer() {
        if (timer === null) return;
        window.clearInterval(timer);
        timer = null;
    }

    /**
     * start auto-scrolling unless it already runs
     */
    function startTimer() {
        if (timer === null) timer = window.setInterval(() => onAutoScroll(), 50);
    }

    /**
     * Mounting pushes or shrinks the viewport: item-aligned content re-positions once, and the focused item
     * is kept in view.
     */
    function mount(node: HTMLDivElement) {
        content.onScrollButtonChange(node);
        const active = select.items.find((item) => item.node === document.activeElement);
        active?.node.scrollIntoView({ block: 'nearest' });
        return clearTimer;
    }

    /**
     * pressing starts auto-scrolling
     */
    function handlePointerDown(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerdown?.(event);
        if (!event.defaultPrevented) startTimer();
    }

    /**
     * hovering takes the highlight off the items and starts auto-scrolling
     */
    function handlePointerMove(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointermove?.(event);
        if (event.defaultPrevented) return;
        content.onItemLeave();
        startTimer();
    }

    /**
     * leaving stops auto-scrolling
     */
    function handlePointerLeave(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointerleave?.(event);
        if (!event.defaultPrevented) clearTimer();
    }
</script>

<div
    bind:this={ref}
    aria-hidden="true"
    {...rest}
    style="flex-shrink: 0;{consumerStyle ? ` ${consumerStyle}` : ''}"
    onpointerdown={handlePointerDown}
    onpointermove={handlePointerMove}
    onpointerleave={handlePointerLeave}
    {@attach mount}
>
    {@render children?.()}
</div>
