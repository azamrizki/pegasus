<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getCheckedState } from '@/frontend/lib/core/composables/useMenu.svelte';
    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';

    import { getMenuItemIndicatorContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuItemIndicator: rendered while its checkbox/radio item is checked (or indeterminate).
     */
    interface Props extends HTMLAttributes<HTMLSpanElement> {
        forceMount?: boolean;
        ref?: HTMLSpanElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { forceMount = false, ref = $bindable(null), children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const indicator = getMenuItemIndicatorContext();

    /**
     * define initialization
     */
    const presence = usePresence(
        () => forceMount || indicator.checked === 'indeterminate' || indicator.checked === true,
    );
</script>

{#if presence.isPresent}
    <span bind:this={ref} {...rest} data-state={getCheckedState(indicator.checked)} {@attach presence.attach}>
        {@render children?.()}
    </span>
{/if}
