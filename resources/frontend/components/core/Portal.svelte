<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { getAllContexts, mount, unmount, untrack } from 'svelte';

    import PortalConsumer from './PortalConsumer.svelte';

    /**
     * define types
     *
     * Radix's Portal: renders its children at the end of `to` (document.body by default) instead of in
     * place, so overlays escape overflow and stacking contexts. The children are mounted as their own
     * tree (with every context of this component), so Svelte never has to remove nodes it moved.
     */
    interface Props {
        to?: HTMLElement | string;
        disabled?: boolean;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { to = 'body', disabled = false, children }: Props = $props();

    /**
     * define variable
     */
    const context = getAllContexts();

    /**
     * define effect
     *
     * Mounting into another part of the document is a side effect by nature; it runs only in the browser.
     */
    $effect(() => {
        if (disabled) return;
        const target = typeof to === 'string' ? document.querySelector<HTMLElement>(to) : to;
        if (!target) return;
        const instance = untrack(() => mount(PortalConsumer, { target, props: { children }, context }));
        return () => {
            void unmount(instance);
        };
    });
</script>

{#if disabled}
    {@render children?.()}
{/if}
