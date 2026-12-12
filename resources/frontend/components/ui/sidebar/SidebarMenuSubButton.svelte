<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAnchorAttributes } from 'svelte/elements';
    import type { SidebarMenuSubButtonSize } from '@/frontend/types/components/ui/sidebar';

    /**
     * define types
     *
     * shadcn's SidebarMenuSubButton: a link in a nested menu. `child` replaces `asChild`.
     */
    interface Props extends HTMLAnchorAttributes {
        size?: SidebarMenuSubButtonSize;
        isActive?: boolean;
        ref?: HTMLAnchorElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { size = 'md', isActive = false, ref = $bindable(null), class: className, child, children, ...rest }: Props = $props();

    /**
     * define variable
     */
    const buttonProps = $derived({
        'data-slot': 'sidebar-menu-sub-button',
        'data-sidebar': 'menu-sub-button',
        'data-size': size,
        'data-active': isActive,
        ...rest,
        'class': ['ui-sidebar-menu-sub-button', className],
    });
</script>

{#if child}
    {@render child({ props: buttonProps })}
{:else}
    <a bind:this={ref} {...buttonProps}>
        {@render children?.()}
    </a>
{/if}
