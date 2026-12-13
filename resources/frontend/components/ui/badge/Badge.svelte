<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { BadgeVariant } from '@/frontend/types/components/ui/badge';

    /**
     * define types
     *
     * `child` replaces Radix's `asChild`: it receives the badge props to spread on its own element.
     */
    interface Props extends HTMLAttributes<HTMLSpanElement> {
        variant?: BadgeVariant;
        ref?: HTMLSpanElement | null;
        children?: Snippet;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
    }

    /**
     * define props
     */
    let { variant = 'default', ref = $bindable(null), class: className, children, child, ...rest }: Props = $props();

    /**
     * define variable
     */
    const childProps = $derived({ 'data-slot': 'badge', 'data-variant': variant, class: ['ui-badge', className], ...rest });
</script>

{#if child}
    {@render child({ props: childProps })}
{:else}
    <span bind:this={ref} {...childProps}>
        {@render children?.()}
    </span>
{/if}
