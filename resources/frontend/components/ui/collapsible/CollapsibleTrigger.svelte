<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { getCollapsibleContext } from '@/frontend/lib/ui/collapsible/context';

    /**
     * define types
     *
     * `child` replaces Radix's `asChild`: it receives the trigger's attributes and handlers to spread on its
     * own element (shadcn wraps a Button). The `ui-collapsible-trigger` class is left out of them, so the
     * child keeps its own classes.
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, child, children, onclick, ...rest }: Props = $props();

    /**
     * define injection
     */
    const collapsible = getCollapsibleContext();

    /**
     * define variable
     */
    const triggerProps: HTMLButtonAttributes = $derived({
        'data-slot': 'collapsible-trigger',
        ...rest,
        'type': 'button',
        'aria-controls': collapsible.contentId,
        'aria-expanded': collapsible.open,
        'data-state': collapsible.open ? 'open' : 'closed',
        'data-disabled': collapsible.disabled ? '' : undefined,
        'disabled': collapsible.disabled,
        'onclick': handleClick,
    });

    /**
     * toggle the collapsible after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (!event.defaultPrevented) collapsible.toggle();
    }
</script>

{#if child}
    {@render child({ props: triggerProps as Record<string, unknown> })}
{:else}
    <button bind:this={ref} {...triggerProps} class={['ui-collapsible-trigger', className]}>
        {@render children?.()}
    </button>
{/if}
