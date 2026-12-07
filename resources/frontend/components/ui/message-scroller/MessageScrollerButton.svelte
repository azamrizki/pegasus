<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import type { MessageScrollerButtonDirection } from '@/frontend/components/core/message-scroller';
    import type { ButtonSize, ButtonVariant } from '@/frontend/components/ui/button';

    import { getMessageScrollerContext } from '@/frontend/components/core/message-scroller';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     *
     * `child` replaces the headless button's `render` prop: it receives the props to spread on a custom
     * element instead of the default Button. Inactive (nothing to scroll toward), the button is inert and
     * leaves the tab order.
     */
    interface Props extends HTMLButtonAttributes {
        /** transcript edge to scroll toward */
        direction?: MessageScrollerButtonDirection;
        /** native scroll behavior when clicked */
        behavior?: ScrollBehavior;
        variant?: ButtonVariant;
        size?: ButtonSize;
        ref?: HTMLElement | null;
        children?: Snippet;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
    }

    /**
     * define props
     */
    let {
        direction = 'end',
        behavior = 'smooth',
        variant = 'secondary',
        size = 'icon-sm',
        type = 'button',
        tabindex,
        onclick,
        ref = $bindable(null),
        class: className,
        children,
        child,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const scroller = getMessageScrollerContext();

    /**
     * define variable
     */
    const active = $derived(direction === 'start' ? scroller.scrollable.start : scroller.scrollable.end);

    const buttonProps = $derived({
        'data-slot': 'message-scroller-button',
        ...rest,
        'data-direction': direction,
        'data-variant': variant,
        'data-size': size,
        'data-active': active ? 'true' : 'false',
        'class': ['ui-message-scroller-button', className],
        type,
        'inert': !active,
        'tabindex': active ? tabindex : -1,
        'onclick': handleClick,
    } as Record<string, unknown>);

    /**
     * scroll toward the button's edge after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        if (!active) return;

        onclick?.(event);
        if (event.defaultPrevented) return;

        event.currentTarget.blur();
        if (direction === 'start') scroller.scrollToStart({ behavior });
        else scroller.scrollToEnd({ behavior });
    }
</script>

{#if child}
    {@render child({ props: buttonProps })}
{:else}
    <Button bind:ref {variant} {size} {...buttonProps}>
        {#if children}
            {@render children()}
        {:else}
            <Icon name="arrow-down" />
            <span class="sr-only">{direction === 'end' ? 'Scroll to end' : 'Scroll to start'}</span>
        {/if}
    </Button>
{/if}
