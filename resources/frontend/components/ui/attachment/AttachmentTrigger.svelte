<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * `child` replaces shadcn's `asChild`: it receives the props the trigger would put on its own <button>
     * (shadcn renders it as a link). `type` is only set on the default button, like shadcn.
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
        children?: Snippet;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
    }

    /**
     * define props
     */
    let { type = 'button', ref = $bindable(null), class: className, children, child, ...rest }: Props = $props();

    /**
     * define variable
     */
    const childProps = $derived({ 'data-slot': 'attachment-trigger', 'class': ['ui-attachment-trigger', className], ...rest });
</script>

{#if child}
    {@render child({ props: childProps })}
{:else}
    <button bind:this={ref} {type} {...childProps}>
        {@render children?.()}
    </button>
{/if}
