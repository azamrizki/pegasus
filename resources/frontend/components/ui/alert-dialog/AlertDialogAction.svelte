<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import type { ButtonSize, ButtonVariant } from '@/frontend/components/ui/button';

    import { Button } from '@/frontend/components/ui/button';
    import { getDialogContext } from '@/frontend/components/ui/dialog/context';

    /**
     * define types
     *
     * shadcn renders Radix's AlertDialog.Action through `<Button asChild>`: a Button that closes the dialog.
     */
    interface Props extends HTMLButtonAttributes {
        variant?: ButtonVariant;
        size?: ButtonSize;
        ref?: HTMLElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { variant = 'default', size = 'default', ref = $bindable(null), class: className, children, onclick, ...rest }: Props = $props();

    /**
     * define injection
     */
    const dialog = getDialogContext();

    /**
     * define variable
     *
     * Radix's Action sits under shadcn's `<Button asChild>`: its data-slot wins over the Button's.
     */
    const buttonProps = $derived({ 'data-slot': 'alert-dialog-action', 'type': 'button', ...rest, 'onclick': handleClick } as Record<string, unknown>);

    /**
     * close the dialog after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (!event.defaultPrevented) dialog.setOpen(false);
    }
</script>

<Button bind:ref {variant} {size} class={className} {...buttonProps}>
    {@render children?.()}
</Button>
