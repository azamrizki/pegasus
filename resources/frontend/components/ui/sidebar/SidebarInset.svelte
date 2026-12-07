<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * shadcn's SidebarInset: the main content next to the sidebar (inset and floating variants style it).
     */
    interface Props extends HTMLAttributes<HTMLElement> {
        ref?: HTMLElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<main bind:this={ref} data-slot="sidebar-inset" class={['ui-sidebar-inset', className]} {...rest}>
    {@render children?.()}
</main>
