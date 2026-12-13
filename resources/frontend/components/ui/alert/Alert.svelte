<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { AlertVariant } from '@/frontend/types/components/ui/alert';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        variant?: AlertVariant;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { variant = 'default', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="alert" data-variant={variant} role="alert" class={['ui-alert', className]} {...rest}>
    {@render children?.()}
</div>
