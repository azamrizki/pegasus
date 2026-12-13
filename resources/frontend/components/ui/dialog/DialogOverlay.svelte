<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';
    import { lockScroll } from '@/frontend/lib/core/composables/useScrollLock';

    import { getDialogContext } from '@/frontend/lib/ui/dialog/context';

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
        data-slot="dialog-overlay"
        data-state={dialog.open ? 'open' : 'closed'}
        class={['ui-dialog-overlay', className]}
        style="pointer-events: auto;"
        {...rest}
        {@attach presence.attach}
        {@attach () => lockScroll()}
    ></div>
{/if}
