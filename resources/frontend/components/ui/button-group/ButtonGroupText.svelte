<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * `child` replaces Radix's `asChild`: it receives the text props to spread on its own element.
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
    const childProps = $derived({ class: ['ui-button-group-text', className], ...rest });
</script>

{#if child}
    {@render child({ props: childProps })}
{:else}
    <div bind:this={ref} {...childProps}>
        {@render children?.()}
    </div>
{/if}
