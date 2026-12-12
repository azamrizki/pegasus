<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { EmptyMediaVariant } from '@/frontend/types/components/ui/empty';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        variant?: EmptyMediaVariant;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { variant = 'default', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="empty-icon" data-variant={variant} class={['ui-empty-icon', className]} {...rest}>
    {@render children?.()}
</div>
