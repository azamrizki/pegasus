<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * shadcn's SidebarGroupAction: the button in a group's top-right corner. `child` replaces `asChild`.
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, child, children, ...rest }: Props = $props();

    /**
     * define variable
     */
    const actionProps = $derived({
        'data-slot': 'sidebar-group-action',
        'data-sidebar': 'group-action',
        ...rest,
        'class': ['ui-sidebar-group-action', className],
    });
</script>

{#if child}
    {@render child({ props: actionProps })}
{:else}
    <button bind:this={ref} {...actionProps}>
        {@render children?.()}
    </button>
{/if}
