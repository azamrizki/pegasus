<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { getDialogContext } from '@/frontend/components/ui/dialog/context';

    /**
     * define types
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, child, children, onclick, ...rest }: Props = $props();

    /**
     * define injection
     */
    const dialog = getDialogContext();

    /**
     * define variable
     */
    const closeProps = $derived({ 'data-slot': 'sheet-close', ...rest, 'type': 'button', 'onclick': handleClick } as HTMLButtonAttributes);

    /**
     * close the sheet after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (!event.defaultPrevented) dialog.setOpen(false);
    }
</script>

{#if child}
    {@render child({ props: closeProps as Record<string, unknown> })}
{:else}
    <button bind:this={ref} {...closeProps} class={['ui-sheet-close', className]}>
        {@render children?.()}
    </button>
{/if}
