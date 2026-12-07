<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * `child` replaces shadcn's `asChild`: it receives the props the content would put on its own <div>
     * (shadcn renders it as a button or a link).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, child, ...rest }: Props = $props();

    /**
     * define variable
     */
    const childProps = $derived({ 'data-slot': 'bubble-content', 'class': ['ui-bubble-content', className], ...rest });
</script>

{#if child}
    {@render child({ props: childProps })}
{:else}
    <div bind:this={ref} {...childProps}>
        {@render children?.()}
    </div>
{/if}
