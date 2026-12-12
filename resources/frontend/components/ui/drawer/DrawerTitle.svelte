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
    const drawer = getDrawerContext();
</script>

<h2 bind:this={ref} id={drawer.titleId} data-slot="drawer-title" class={['ui-drawer-title', className]} {...rest}>
    {@render children?.()}
</h2>
