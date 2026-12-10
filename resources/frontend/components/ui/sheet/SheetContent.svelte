<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { FocusOutsideEvent, PointerDownOutsideEvent } from '@/frontend/components/core/composables/useDismissableLayer.svelte';
    import type { SheetSide } from './types';

    import { onMount } from 'svelte';
    import { DialogPortal } from '@/frontend/components/ui/dialog';
    import { getDialogContext } from '@/frontend/components/ui/dialog/context';
    import { Icon } from '@/frontend/components/ui/icon';
    import { dismissableLayer } from '@/frontend/components/core/composables/useDismissableLayer.svelte';
    import { focus, focusScope, useFocusGuards } from '@/frontend/components/core/composables/useFocusScope.svelte';
    import { usePresence } from '@/frontend/components/core/composables/usePresence.svelte';
    import { hideOthers } from '@/frontend/components/core/composables/useScrollLock';

    import SheetOverlay from './SheetOverlay.svelte';

    /**
     * define types
     *
     * shadcn's SheetContent: portal, overlay, Radix's Dialog.Content sliding in from `side`, and a close
     * button in its corner. shadcn picks the side's classes in JS; here `data-side` selects them in CSS.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        side?: SheetSide;
        showCloseButton?: boolean;
        forceMount?: boolean;
        onOpenAutoFocus?: (event: Event) => void;
        onCloseAutoFocus?: (event: Event) => void;
        onEscapeKeyDown?: (event: KeyboardEvent) => void;
        onPointerDownOutside?: (event: PointerDownOutsideEvent) => void;
        onFocusOutside?: (event: FocusOutsideEvent) => void;
        onInteractOutside?: (event: PointerDownOutsideEvent | FocusOutsideEvent) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        side = 'right',
        showCloseButton = true,
        forceMount = false,
        onOpenAutoFocus,
        onCloseAutoFocus,
        onEscapeKeyDown,
        onPointerDownOutside,
        onFocusOutside,
        onInteractOutside,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const dialog = getDialogContext();

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || dialog.open);

    onMount(() => useFocusGuards());

    /**
     * define variable
     *
     * The non-modal sheet remembers outside interactions so closing doesn't pull focus back (Radix).
     */
    let interactedOutside = false;
    let pointerDownOutside = false;

    /**
     * modal content hides the rest of the page from assistive technology
     */
    function modalEffects(node: HTMLElement) {
        if (dialog.modal) return hideOthers([node]);
    }

    /**
     * modal: a right click or ctrl+click outside doesn't close
     */
    function handlePointerDownOutside(event: PointerDownOutsideEvent) {
        onPointerDownOutside?.(event);
        const original = event.detail.originalEvent;
        if (dialog.modal && (original.button === 2 || (original.button === 0 && original.ctrlKey))) event.preventDefault();
    }

    /**
     * modal sheets ignore focus moving outside (only possible programmatically)
     */
    function handleFocusOutside(event: FocusOutsideEvent) {
        onFocusOutside?.(event);
        if (dialog.modal) event.preventDefault();
    }

    /**
     * Radix's non-modal rules: pressing the trigger is not outside, and focus after a pointer-down outside stays
     */
    function handleInteractOutside(event: PointerDownOutsideEvent | FocusOutsideEvent) {
        onInteractOutside?.(event);
        if (dialog.modal) return;
        if (!event.defaultPrevented) {
            interactedOutside = true;
            if (event.detail.originalEvent.type === 'pointerdown') pointerDownOutside = true;
        }
        if (dialog.trigger?.contains(event.target as Node)) event.preventDefault();
        if (event.detail.originalEvent.type === 'focusin' && pointerDownOutside) event.preventDefault();
    }

    /**
     * give focus back to the trigger on close
     */
    function handleCloseAutoFocus(event: Event) {
        onCloseAutoFocus?.(event);
        if (!event.defaultPrevented) {
            if (dialog.modal || !interactedOutside) focus(dialog.trigger);
            event.preventDefault();
        }
        interactedOutside = false;
        pointerDownOutside = false;
    }
</script>

<DialogPortal>
    <SheetOverlay />
    {#if presence.isPresent}
        <div
            bind:this={ref}
            id={dialog.contentId}
            role="dialog"
            tabindex="-1"
            aria-labelledby={dialog.titleId}
            aria-describedby={dialog.descriptionId}
            data-slot="sheet-content"
            data-side={side}
            data-state={dialog.open ? 'open' : 'closed'}
            class={['ui-sheet-content', className]}
            style="pointer-events: auto;"
            {...rest}
            {@attach presence.attach}
            {@attach modalEffects}
            {@attach dismissableLayer(() => ({
                disableOutsidePointerEvents: dialog.modal && dialog.open,
                onEscapeKeyDown,
                onPointerDownOutside: handlePointerDownOutside,
                onFocusOutside: handleFocusOutside,
                onInteractOutside: handleInteractOutside,
                onDismiss: () => dialog.setOpen(false),
            }))}
            {@attach focusScope(() => ({ trapped: dialog.modal && dialog.open, loop: true, onMountAutoFocus: onOpenAutoFocus, onUnmountAutoFocus: handleCloseAutoFocus }))}
        >
            {@render children?.()}
            {#if showCloseButton}
                <button type="button" class="ui-sheet-content-close" onclick={() => dialog.setOpen(false)}>
                    <Icon name="x" class="size-4" />
                    <span class="sr-only">Close</span>
                </button>
            {/if}
        </div>
    {/if}
</DialogPortal>
