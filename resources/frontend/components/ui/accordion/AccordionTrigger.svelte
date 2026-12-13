<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { Icon } from '@/frontend/components/ui/icon';
    import { getAccordionContext, getAccordionItemContext } from '@/frontend/lib/ui/accordion/context';

    /**
     * define types
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, onclick, ...rest }: Props = $props();

    /**
     * define injection
     */
    const accordion = getAccordionContext();
    const item = getAccordionItemContext();

    /**
     * define variable
     */
    const state = $derived(item.open ? 'open' : 'closed');

    /**
     * toggle the item after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (!event.defaultPrevented) item.toggle();
    }
</script>

<h3 data-orientation={accordion.orientation} data-state={state} data-disabled={item.disabled ? '' : undefined} class="ui-accordion-header">
    <button
        bind:this={ref}
        type="button"
        id={item.triggerId}
        aria-controls={item.contentId}
        aria-expanded={item.open}
        aria-disabled={(item.open && !accordion.collapsible) || undefined}
        data-orientation={accordion.orientation}
        data-state={state}
        data-disabled={item.disabled ? '' : undefined}
        disabled={item.disabled}
        data-slot="accordion-trigger"
        class={['ui-accordion-trigger', className]}
        {...rest}
        onclick={handleClick}
        {@attach accordion.registerTrigger}
    >
        {@render children?.()}
        <Icon name="chevron-down" class="ui-accordion-trigger-icon" />
    </button>
</h3>
