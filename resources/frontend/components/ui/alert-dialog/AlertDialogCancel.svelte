<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import type { ButtonSize, ButtonVariant } from '@/frontend/components/ui/button';

    import { Button } from '@/frontend/components/ui/button';
    import { getDialogContext } from '@/frontend/lib/ui/dialog/context';

    import { getAlertDialogContentContext } from '@/frontend/lib/ui/alert-dialog/context';

    /**
     * define types
     *
     * shadcn renders Radix's AlertDialog.Cancel through `<Button variant="outline" asChild>`: a Button that
     * closes the dialog and receives focus when it opens.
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
    let { variant = 'outline', size = 'default', ref = $bindable(null), class: className, children, onclick, ...rest }: Props = $props();

    /**
     * define injection
     */
    const dialog = getDialogContext();
    const content = getAlertDialogContentContext();

    /**
     * define variable
     *
     * Radix's Cancel sits under shadcn's `<Button asChild>`: its data-slot wins over the Button's.
     */
    const buttonProps = $derived({ 'data-slot': 'alert-dialog-cancel', 'type': 'button', ...rest, 'onclick': handleClick } as Record<string, unknown>);

    const track: Attachment<HTMLElement> = (node) => {
        content.cancel = node;
        return () => {
            if (content.cancel === node) content.cancel = null;
        };
    };

    /**
     * close the dialog after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (!event.defaultPrevented) dialog.setOpen(false);
    }
</script>

<Button bind:ref {variant} {size} class={className} {...buttonProps} {@attach track}>
    {@render children?.()}
</Button>
