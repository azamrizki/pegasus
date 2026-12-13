<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { AttachmentMediaVariant } from '@/frontend/types/components/ui/attachment';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        variant?: AttachmentMediaVariant;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { variant = 'icon', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="attachment-media" data-variant={variant} class={['ui-attachment-media', className]} {...rest}>
    {@render children?.()}
</div>
