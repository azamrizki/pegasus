<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { getDialogContext } from '@/frontend/lib/ui/dialog/context';
    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';
    import { lockScroll } from '@/frontend/lib/core/composables/useScrollLock';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        forceMount?: boolean;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { forceMount = false, ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define injection
     */
    const dialog = getDialogContext();

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || dialog.open);
</script>

{#if dialog.modal && presence.isPresent}
    <div
        bind:this={ref}
        data-slot="sheet-overlay"
        data-state={dialog.open ? 'open' : 'closed'}
        class={['ui-sheet-overlay', className]}
        style="pointer-events: auto;"
        {...rest}
        {@attach presence.attach}
        {@attach () => lockScroll()}
    ></div>
{/if}
