<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getDrawerContext } from '@/frontend/lib/ui/drawer/context';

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
    const drawer = getDrawerContext();
</script>

<p bind:this={ref} id={drawer.descriptionId} data-slot="drawer-description" class={['ui-drawer-description', className]} {...rest}>
    {@render children?.()}
</p>
