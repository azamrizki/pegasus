<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps, Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import type { SidebarMenuButtonSize, SidebarMenuButtonVariant } from '@/frontend/types/components/ui/sidebar';

    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    import { getSidebarContext } from '@/frontend/lib/ui/sidebar/context';

    /**
     * define types
     *
     * shadcn's SidebarMenuButton. `child` replaces `asChild`: it receives the props the button would put on its
     * own element. Props handed down by a parent trigger's `child` snippet (DropdownMenuTrigger,
     * CollapsibleTrigger) arrive in `rest` and are spread after the button's own attributes, as shadcn spreads
     * `{...props}` (so `data-slot` becomes the trigger's). With `tooltip`, the button becomes a TooltipTrigger
     * whose content shows only while the sidebar is collapsed to icons on desktop; the TooltipTrigger's own
     * attributes lose to the button's, as with Radix's Slot. shadcn renders no attribute for `variant`: the outline variant is a
     * modifier class.
     */
    interface Props extends HTMLButtonAttributes {
        isActive?: boolean;
        variant?: SidebarMenuButtonVariant;
        size?: SidebarMenuButtonSize;
        /** shadcn's `tooltip`: its text, or TooltipContent props whose `children` is text or a snippet */
        tooltip?: string | (Omit<ComponentProps<typeof TooltipContent>, 'children'> & { children?: string | Snippet });
        ref?: HTMLButtonElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { isActive = false, variant = 'default', size = 'default', tooltip, ref = $bindable(null), class: className, child, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const sidebar = getSidebarContext();

    /**
     * define variable
     */
    const tooltipObject = $derived(typeof tooltip === 'string' ? { children: tooltip } : (tooltip ?? {}));
    const tooltipProps = $derived.by(() => {
        const { children: _, ...props } = tooltipObject;
        return props;
    });
    const tooltipContent = $derived(tooltipObject.children);

    /**
     * The consumer's attributes without its event handlers: TooltipTrigger already composes those with its own.
     */
    const restAttributes = $derived(Object.fromEntries(Object.entries(rest).filter(([key]) => !key.startsWith('on'))));

    /**
     * the button's own attributes over the incoming ones (TooltipTrigger's), then the consumer's over both
     */
    function buttonProps(incoming: Record<string, unknown>): Record<string, unknown> {
        return {
            ...incoming,
            'data-slot': 'sidebar-menu-button',
            'data-sidebar': 'menu-button',
            'data-size': size,
            'data-active': isActive,
            ...restAttributes,
            'class': ['ui-sidebar-menu-button', 'peer/menu-button', { 'ui-sidebar-menu-button-outline': variant === 'outline' }, className],
        };
    }
</script>

{#snippet button(incoming: Record<string, unknown>)}
    {#if child}
        {@render child({ props: buttonProps(incoming) })}
    {:else}
        <button bind:this={ref} {...buttonProps(incoming)}>
            {@render children?.()}
        </button>
    {/if}
{/snippet}

{#if !tooltip}
    {@render button(rest)}
{:else}
    <Tooltip>
        <TooltipTrigger {...rest}>
            {#snippet child({ props })}
                {@render button(props)}
            {/snippet}
        </TooltipTrigger>
        <TooltipContent side="right" align="center" hidden={sidebar.state !== 'collapsed' || sidebar.isMobile} {...tooltipProps}>
            {#if typeof tooltipContent === 'function'}
                {@render tooltipContent()}
            {:else}
                {tooltipContent}
            {/if}
        </TooltipContent>
    </Tooltip>
{/if}
