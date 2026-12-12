<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { MarkerVariant } from '@/frontend/types/components/ui/marker';

    /**
     * define types
     *
     * `child` replaces shadcn's `asChild`: it receives the props the marker would put on its own <div>
     * (shadcn renders it as a link or a button).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        variant?: MarkerVariant;
        ref?: HTMLDivElement | null;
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
    const childProps = $derived({ 'data-slot': 'marker', 'data-variant': variant, 'class': ['ui-marker', 'group/marker', className], ...rest });
</script>

{#if child}
    {@render child({ props: childProps })}
{:else}
    <div bind:this={ref} {...childProps}>
        {@render children?.()}
    </div>
{/if}
