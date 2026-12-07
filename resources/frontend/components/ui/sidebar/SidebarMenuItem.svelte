<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * shadcn's SidebarMenuItem: one entry; `group/menu-item` lets its action and badge react to hover and focus.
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

<li bind:this={ref} data-slot="sidebar-menu-item" data-sidebar="menu-item" class={['ui-sidebar-menu-item', 'group/menu-item', className]} {...rest}>
    {@render children?.()}
</li>
