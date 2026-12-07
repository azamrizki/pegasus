<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { Button } from '@/frontend/components/ui/button';

    import DialogClose from './DialogClose.svelte';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        showCloseButton?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { showCloseButton = false, ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="dialog-footer" class={['ui-dialog-footer', className]} {...rest}>
    {@render children?.()}
    {#if showCloseButton}
        <DialogClose>
            {#snippet child({ props })}
                <Button variant="outline" {...props}>Close</Button>
            {/snippet}
        </DialogClose>
    {/if}
</div>
