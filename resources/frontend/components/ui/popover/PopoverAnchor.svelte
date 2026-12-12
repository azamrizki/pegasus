<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getPopoverContext } from '@/frontend/lib/ui/popover/context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     *
     * The anchor takes over positioning from the trigger while it is mounted.
     */
    const popover = getPopoverContext();
    popover.hasCustomAnchor = true;
</script>

<div bind:this={ref} data-slot="popover-anchor" class={['ui-popover-anchor', className]} {...rest} {@attach popover.popper.anchor}>
    {@render children?.()}
</div>
