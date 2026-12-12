<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { useCollapsibleContent } from '@/frontend/lib/core/composables/useCollapsibleContent.svelte';
    import { getCollapsibleContext } from '@/frontend/lib/ui/collapsible/context';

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
    const collapsible = getCollapsibleContext();

    /**
     * define initialization
     *
     * The element stays in the DOM (hidden when closed) and keeps its children until the close animation ends.
     */
    const content = useCollapsibleContent(() => collapsible.open);
</script>

<div
    bind:this={ref}
    data-slot="collapsible-content"
    data-state={collapsible.open ? 'open' : 'closed'}
    data-disabled={collapsible.disabled ? '' : undefined}
    id={collapsible.contentId}
    hidden={!content.isPresent}
    class={['ui-collapsible-content', className]}
    style:--radix-collapsible-content-height={content.height ? `${content.height}px` : undefined}
    style:--radix-collapsible-content-width={content.width ? `${content.width}px` : undefined}
    {...rest}
    {@attach content.attach}
>
    {#if content.isPresent}
        {@render children?.()}
    {/if}
</div>
