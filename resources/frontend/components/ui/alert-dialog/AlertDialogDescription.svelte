<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getDialogContext } from '@/frontend/components/ui/dialog/context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLParagraphElement> {
        ref?: HTMLParagraphElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const dialog = getDialogContext();
</script>

<p bind:this={ref} id={dialog.descriptionId} data-slot="alert-dialog-description" class={['ui-alert-dialog-description', className]} {...rest}>
    {@render children?.()}
</p>
