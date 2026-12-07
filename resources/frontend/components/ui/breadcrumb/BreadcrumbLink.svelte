<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAnchorAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * `child` replaces shadcn's `asChild`: it receives the props the link would put on its own <a>.
     */
    interface Props extends HTMLAnchorAttributes {
        ref?: HTMLAnchorElement | null;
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
    const childProps = $derived({ 'data-slot': 'breadcrumb-link', class: ['ui-breadcrumb-link', className], ...rest });
</script>

{#if child}
    {@render child({ props: childProps })}
{:else}
    <a bind:this={ref} {...childProps}>
        {@render children?.()}
    </a>
{/if}
