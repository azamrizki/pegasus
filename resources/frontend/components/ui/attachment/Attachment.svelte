<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { AttachmentOrientation, AttachmentSize, AttachmentState } from '@/frontend/types/components/ui/attachment';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        state?: AttachmentState;
        size?: AttachmentSize;
        orientation?: AttachmentOrientation;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { state = 'done', size = 'default', orientation = 'horizontal', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div
    bind:this={ref}
    data-slot="attachment"
    data-state={state}
    data-size={size}
    data-orientation={orientation}
    class={['ui-attachment', 'group/attachment', className]}
    {...rest}
>
    {@render children?.()}
</div>
