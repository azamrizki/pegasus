<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * shadcn's SidebarMenuSub: the nested list under a menu item.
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

<ul bind:this={ref} data-slot="sidebar-menu-sub" data-sidebar="menu-sub" class={['ui-sidebar-menu-sub', className]} {...rest}>
    {@render children?.()}
</ul>
