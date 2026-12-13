<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { useCollapsibleContent } from '@/frontend/lib/core/composables/useCollapsibleContent.svelte';
    import { getAccordionContext, getAccordionItemContext } from '@/frontend/lib/ui/accordion/context';

    /**
     * define types
     *
     * Like shadcn, `class` styles the inner wrapper; the other attributes go to the region element.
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
    const accordion = getAccordionContext();
    const item = getAccordionItemContext();

    /**
     * define initialization
     *
     * The region stays in the DOM (hidden when closed) and keeps its children until accordion-up ends.
     */
    const content = useCollapsibleContent(() => item.open);
</script>

<div
    bind:this={ref}
    role="region"
    id={item.contentId}
    aria-labelledby={item.triggerId}
    data-orientation={accordion.orientation}
    data-state={item.open ? 'open' : 'closed'}
    data-disabled={item.disabled ? '' : undefined}
    hidden={!content.isPresent}
    data-slot="accordion-content"
    class="ui-accordion-content"
    style:--radix-collapsible-content-height={content.height ? `${content.height}px` : undefined}
    style:--radix-collapsible-content-width={content.width ? `${content.width}px` : undefined}
    style:--radix-accordion-content-height="var(--radix-collapsible-content-height)"
    style:--radix-accordion-content-width="var(--radix-collapsible-content-width)"
    {...rest}
    {@attach content.attach}
>
    {#if content.isPresent}
        <div class={['ui-accordion-content-inner', className]}>
            {@render children?.()}
        </div>
    {/if}
</div>
