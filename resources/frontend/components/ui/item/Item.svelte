<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { ItemVariant, ItemSize } from '@/frontend/types/components/ui/item';

    /**
     * define types
     *
     * `child` replaces shadcn's `asChild`: it receives the props the item would put on its own <div>.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        variant?: ItemVariant;
        size?: ItemSize;
        ref?: HTMLDivElement | null;
        children?: Snippet;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
    }

    /**
     * define props
     */
    let { variant = 'default', size = 'default', ref = $bindable(null), class: className, children, child, ...rest }: Props = $props();

    /**
     * define variable
     */
    const childProps = $derived({
        'data-slot': 'item',
        'data-variant': variant,
        'data-size': size,
        class: ['ui-item', 'group/item', className],
        ...rest,
    });
</script>

{#if child}
    {@render child({ props: childProps })}
{:else}
    <div bind:this={ref} {...childProps}>
        {@render children?.()}
    </div>
{/if}
