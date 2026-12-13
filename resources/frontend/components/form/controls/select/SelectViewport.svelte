<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getSelectContentContext } from '@/frontend/lib/form/controls/select/context';

    /**
     * define types
     *
     * Radix's SelectViewport (shadcn renders it inside SelectContent). Its `position: relative` makes
     * `item.offsetTop` relative to the viewport for item-aligned positioning; the scrollbar is hidden in
     * select.css, as Radix's injected <style> does.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), style: consumerStyle, onscroll, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const content = getSelectContentContext();

    /**
     * define variable
     */
    const CONTENT_MARGIN = 10;
    let prevScrollTop = 0;

    /**
     * register the viewport with the content
     */
    function track(node: HTMLDivElement) {
        content.setViewport(node);
        return () => content.setViewport(null);
    }

    /**
     * item-aligned: scrolling grows the content towards the viewport edge before the list itself scrolls
     */
    function handleScroll(event: UIEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onscroll?.(event);
        if (event.defaultPrevented) return;
        const viewport = event.currentTarget;
        const wrapper = content.contentWrapper;
        if (content.shouldExpandOnScroll && wrapper) {
            const scrolledBy = Math.abs(prevScrollTop - viewport.scrollTop);
            if (scrolledBy > 0) {
                const availableHeight = window.innerHeight - CONTENT_MARGIN * 2;
                const cssMinHeight = parseFloat(wrapper.style.minHeight);
                const cssHeight = parseFloat(wrapper.style.height);
                const prevHeight = Math.max(cssMinHeight, cssHeight);
                if (prevHeight < availableHeight) {
                    const nextHeight = prevHeight + scrolledBy;
                    const clampedNextHeight = Math.min(availableHeight, nextHeight);
                    const heightDiff = nextHeight - clampedNextHeight;
                    wrapper.style.height = clampedNextHeight + 'px';
                    if (wrapper.style.bottom === '0px') {
                        viewport.scrollTop = heightDiff > 0 ? heightDiff : 0;
                        wrapper.style.justifyContent = 'flex-end';
                    }
                }
            }
        }
        prevScrollTop = viewport.scrollTop;
    }
</script>

<div
    bind:this={ref}
    data-radix-select-viewport=""
    role="presentation"
    {...rest}
    style="position: relative; flex: 1 1 0%; overflow: hidden auto;{consumerStyle ? ` ${consumerStyle}` : ''}"
    onscroll={handleScroll}
    {@attach track}
>
    {@render children?.()}
</div>
