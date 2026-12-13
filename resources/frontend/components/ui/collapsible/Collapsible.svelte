<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { setCollapsibleContext } from '@/frontend/lib/ui/collapsible/context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        disabled?: boolean;
        ref?: HTMLDivElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { defaultOpen = false, open = $bindable(defaultOpen), onOpenChange, disabled = false, ref = $bindable(null), class: className, child, children, ...rest }: Props = $props();

    /**
     * define variable
     */
    const contentId = $props.id();

    /** Radix's Root attributes; with `child` (asChild) they go on the consumer's element instead of a div */
    const rootProps = $derived({
        'data-slot': 'collapsible',
        'data-state': open ? 'open' : 'closed',
        'data-disabled': disabled ? '' : undefined,
        'class': ['ui-collapsible', className],
        ...rest,
    });

    /**
     * define injection
     */
    setCollapsibleContext({
        get open() {
            return open;
        },
        get disabled() {
            return disabled;
        },
        contentId,
        toggle: () => {
            open = !open;
            onOpenChange?.(open);
        },
    });
</script>

{#if child}
    {@render child({ props: rootProps })}
{:else}
    <div bind:this={ref} {...rootProps}>
        {@render children?.()}
    </div>
{/if}
