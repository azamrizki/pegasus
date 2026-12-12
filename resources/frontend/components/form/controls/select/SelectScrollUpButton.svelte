<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { Icon } from '@/frontend/components/ui/icon';

    import { getSelectContentContext } from '@/frontend/lib/form/controls/select/context';

    import SelectScrollButtonImpl from './SelectScrollButtonImpl.svelte';

    /**
     * define types
     *
     * Rendered only while the viewport has items above the visible part.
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
    const content = getSelectContentContext();

    /**
     * define variable
     */
    let canScroll = $state(false);

    /**
     * define effect
     *
     * Follows the viewport's scroll position once the content is placed (Radix's layout effect). The first
     * check comes from the content, before it moves focus into the list.
     */
    $effect(() => content.registerScrollButton(update));

    $effect(() => {
        const viewport = content.viewport;
        if (!viewport || !content.isPositioned) return;
        viewport.addEventListener('scroll', update);
        return () => viewport.removeEventListener('scroll', update);
    });

    /**
     * show the button while the viewport can scroll this way
     */
    function update() {
        const viewport = content.viewport;
        if (viewport) canScroll = viewport.scrollTop > 0;
    }

    /**
     * scroll by one item height
     */
    function autoScroll() {
        const viewport = content.viewport;
        const item = content.selectedItem?.node;
        if (viewport && item) viewport.scrollTop = viewport.scrollTop - item.offsetHeight;
    }
</script>

{#if canScroll}
    <SelectScrollButtonImpl
        bind:ref
        data-slot="select-scroll-up-button"
        class={['ui-select-scroll-up-button', className]}
        onAutoScroll={autoScroll}
        {...rest}
    >
        {#if children}{@render children()}{:else}<Icon name="chevron-up" class="size-4" />{/if}
    </SelectScrollButtonImpl>
{/if}
