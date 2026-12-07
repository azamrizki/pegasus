<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * shadcn's SidebarFooter: the sticky bottom area of the sidebar.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="sidebar-footer" data-sidebar="footer" class={['ui-sidebar-footer', className]} {...rest}>
    {@render children?.()}
</div>
