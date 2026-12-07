<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * shadcn's SidebarMenu: the list of menu items.
     */
    interface Props extends HTMLAttributes<HTMLUListElement> {
        ref?: HTMLUListElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<ul bind:this={ref} data-slot="sidebar-menu" data-sidebar="menu" class={['ui-sidebar-menu', className]} {...rest}>
    {@render children?.()}
</ul>
