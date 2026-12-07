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
    interface Props extends HTMLAttributes<HTMLHeadingElement> {
        ref?: HTMLHeadingElement | null;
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

<h2 bind:this={ref} id={dialog.titleId} data-slot="alert-dialog-title" class={['ui-alert-dialog-title', className]} {...rest}>
    {@render children?.()}
</h2>
