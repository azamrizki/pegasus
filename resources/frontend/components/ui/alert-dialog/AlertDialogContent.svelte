<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import type { AlertDialogSize } from '@/frontend/types/components/ui/alert-dialog';

    import { onMount } from 'svelte';
    import { getDialogContext } from '@/frontend/lib/ui/dialog/context';
    import { dismissableLayer } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import { focus, focusScope, useFocusGuards } from '@/frontend/lib/core/composables/useFocusScope.svelte';
    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';
    import { hideOthers } from '@/frontend/lib/core/composables/useScrollLock';

    import AlertDialogOverlay from './AlertDialogOverlay.svelte';
    import AlertDialogPortal from './AlertDialogPortal.svelte';
    import { setAlertDialogContentContext } from '@/frontend/lib/ui/alert-dialog/context';

    /**
     * define types
     *
     * shadcn's AlertDialogContent: portal, overlay and Radix's AlertDialog.Content, a modal dialog content
     * with role="alertdialog" that no outside interaction dismisses and that focuses Cancel on open.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        size?: AlertDialogSize;
        forceMount?: boolean;
        onOpenAutoFocus?: (event: Event) => void;
        onCloseAutoFocus?: (event: Event) => void;
        onEscapeKeyDown?: (event: KeyboardEvent) => void;
        onFocusOutside?: (event: FocusOutsideEvent) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        size = 'default',
        forceMount = false,
        onOpenAutoFocus,
        onCloseAutoFocus,
        onEscapeKeyDown,
        onFocusOutside,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const dialog = getDialogContext();
    const content = { cancel: null as HTMLElement | null };

    setAlertDialogContentContext(content);

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || dialog.open);

    onMount(() => useFocusGuards());

    /**
     * focus Cancel instead of the first tabbable, unless the consumer prevented it
     */
    function handleOpenAutoFocus(event: Event) {
        onOpenAutoFocus?.(event);
        if (event.defaultPrevented) return;
        event.preventDefault();
        content.cancel?.focus({ preventScroll: true });
    }

    /**
     * an alert dialog is never dismissed from outside
     */
    function preventOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        event.preventDefault();
    }

    /**
     * modal content ignores focus moving outside (only possible programmatically)
     */
    function handleFocusOutside(event: FocusOutsideEvent) {
        onFocusOutside?.(event);
        event.preventDefault();
    }

    /**
     * give focus back to the trigger on close
     */
    function handleCloseAutoFocus(event: Event) {
        onCloseAutoFocus?.(event);
        if (event.defaultPrevented) return;
        event.preventDefault();
        focus(dialog.trigger);
    }
</script>

<AlertDialogPortal>
    <AlertDialogOverlay />
    {#if presence.isPresent}
        <div
            bind:this={ref}
            id={dialog.contentId}
            role="alertdialog"
            tabindex="-1"
            aria-labelledby={dialog.titleId}
            aria-describedby={dialog.descriptionId}
            data-slot="alert-dialog-content"
            data-size={size}
            data-state={dialog.open ? 'open' : 'closed'}
            class={['ui-alert-dialog-content', 'group/alert-dialog-content', className]}
            style="pointer-events: auto;"
            {...rest}
            {@attach presence.attach}
            {@attach (node) => hideOthers([node])}
            {@attach dismissableLayer(() => ({
                disableOutsidePointerEvents: dialog.open,
                onEscapeKeyDown,
                onPointerDownOutside: preventOutside,
                onFocusOutside: handleFocusOutside,
                onInteractOutside: preventOutside,
                onDismiss: () => dialog.setOpen(false),
            }))}
            {@attach focusScope(() => ({ trapped: dialog.open, loop: true, onMountAutoFocus: handleOpenAutoFocus, onUnmountAutoFocus: handleCloseAutoFocus }))}
        >
            {@render children?.()}
        </div>
    {/if}
</AlertDialogPortal>
