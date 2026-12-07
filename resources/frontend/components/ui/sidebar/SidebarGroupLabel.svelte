<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * shadcn's SidebarGroupLabel. `child` replaces `asChild`: it receives the props the label would put on its
     * own <div> (shadcn wraps a CollapsibleTrigger).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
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
    const labelProps = $derived({
        'data-slot': 'sidebar-group-label',
        'data-sidebar': 'group-label',
        ...rest,
        'class': ['ui-sidebar-group-label', className],
    });
</script>

{#if child}
    {@render child({ props: labelProps })}
{:else}
    <div bind:this={ref} {...labelProps}>
        {@render children?.()}
    </div>
{/if}
