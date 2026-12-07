<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * shadcn's SidebarMenuSubItem: one entry of a nested list.
     */
    interface Props extends HTMLAttributes<HTMLLIElement> {
        ref?: HTMLLIElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<li bind:this={ref} data-slot="sidebar-menu-sub-item" data-sidebar="menu-sub-item" class={['ui-sidebar-menu-sub-item', 'group/menu-sub-item', className]} {...rest}>
    {@render children?.()}
</li>
