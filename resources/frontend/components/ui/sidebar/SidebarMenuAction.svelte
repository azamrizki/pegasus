<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * shadcn's SidebarMenuAction: the button on the right of a menu button. `showOnHover` hides it on desktop
     * until the item is hovered or focused; shadcn renders no attribute for it, so it is a modifier class.
     * `child` replaces `asChild`; props handed down by a parent trigger's `child` snippet arrive in `rest`.
     */
    interface Props extends HTMLButtonAttributes {
        showOnHover?: boolean;
        ref?: HTMLButtonElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { showOnHover = false, ref = $bindable(null), class: className, child, children, ...rest }: Props = $props();

    /**
     * define variable
     */
    const actionProps = $derived({
        'data-slot': 'sidebar-menu-action',
        'data-sidebar': 'menu-action',
        ...rest,
        'class': ['ui-sidebar-menu-action', { 'ui-sidebar-menu-action-show-on-hover': showOnHover }, className],
    });
</script>

{#if child}
    {@render child({ props: actionProps })}
{:else}
    <button bind:this={ref} {...actionProps}>
        {@render children?.()}
    </button>
{/if}
