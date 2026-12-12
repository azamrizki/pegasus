<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { Align, Side } from '@/frontend/lib/core/composables/usePopper.svelte';
    import type { ComboboxAnchorRef } from '@/frontend/types/components/form/controls/combobox';

    import { dismissableLayer } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';

    import { Portal } from '@/frontend/components/core';

    import { getComboboxContext, setComboboxPopupContext } from '@/frontend/lib/form/controls/combobox/context';
    import { VISUALLY_HIDDEN } from '@/frontend/lib/form/controls/combobox/utils';

    /**
     * define types
     *
     * shadcn's ComboboxContent: base-ui's Portal + Positioner + Popup. The positioner is the Popper's
     * floating wrapper (role="presentation", `isolate z-50`); the popup carries base-ui's state attributes
     * and the positioner's CSS variables (--anchor-width, --available-height, --transform-origin, ...).
     * `anchor` (an element or a { current } box, see useComboboxAnchor) replaces the input as the anchor.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        side?: Side;
        sideOffset?: number;
        align?: Align;
        alignOffset?: number;
        collisionPadding?: number;
        anchor?: HTMLElement | ComboboxAnchorRef | null;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        side = 'bottom',
        sideOffset = 6,
        align = 'start',
        alignOffset = 0,
        collisionPadding = 5,
        anchor,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const combobox = getComboboxContext();
    const popper = combobox.popper;

    setComboboxPopupContext({ inside: true });

    /**
     * define initialization
     */
    const presence = usePresence(() => combobox.open);

    /**
     * define variable
     */
    const anchorElement = $derived(
        anchor instanceof HTMLElement
            ? anchor
            : (anchor?.current ??
                  (combobox.inputInsidePopup
                      ? combobox.triggerElement
                      : (combobox.inputGroupElement ?? combobox.inputElement))),
    );
    const dataState = $derived({
        'data-open': combobox.open ? '' : undefined,
        'data-closed': combobox.open ? undefined : '',
        'data-side': popper.placedSide,
        'data-align': popper.placedAlign,
        'data-empty': combobox.listEmpty ? '' : undefined,
    });

    const style = [
        '--anchor-width: var(--radix-popper-anchor-width)',
        '--anchor-height: var(--radix-popper-anchor-height)',
        '--available-width: var(--radix-popper-available-width)',
        '--available-height: var(--radix-popper-available-height)',
        '--transform-origin: var(--radix-popper-transform-origin)',
    ].join('; ');

    /**
     * position against the input (or the trigger, or the custom anchor)
     */
    function positioner(node: HTMLElement) {
        const target = anchorElement;
        return target ? popper.anchor(target) : undefined;
    }

    /**
     * register the popup; its removal (after the exit animation) runs base-ui's close cleanup
     */
    function track(node: HTMLDivElement) {
        combobox.popupElement = node;
        combobox.mounted = true;
        return () => {
            if (combobox.popupElement === node) combobox.popupElement = null;
            combobox.mounted = false;
            combobox.onPopupUnmount();
            if (combobox.inputInsidePopup && (!document.activeElement || document.activeElement === document.body)) {
                combobox.triggerElement?.focus();
            }
        };
    }

    /**
     * focusing the list or the popup itself sends the focus back to the input
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        const target = event.target as Node | null;
        if (target === event.currentTarget || (target && combobox.listElement?.contains(target))) {
            combobox.inputElement?.focus();
        }
    }

    /**
     * the screen-reader dismiss button base-ui renders after the popup
     */
    function dismiss() {
        combobox.setOpen(false, 'close-press');
    }
</script>

{#if presence.isPresent}
    <Portal>
        <div
            role="presentation"
            class="isolate z-50"
            inert={!combobox.open}
            {...dataState}
            style={popper.wrapperStyle}
            {@attach popper.floating(() => ({ side, sideOffset, align, alignOffset, collisionPadding, copyZIndex: false }))}
            {@attach positioner}
        >
            <div
                bind:this={ref}
                id={combobox.inputInsidePopup ? `${combobox.id}-popup` : undefined}
                role={combobox.inputInsidePopup ? 'dialog' : 'presentation'}
                tabindex="-1"
                data-base-ui-focusable=""
                data-slot="combobox-content"
                data-chips={anchor ? 'true' : 'false'}
                {...dataState}
                class={['ui-combobox-content', 'group/combobox-content', className]}
                style="{style}; {popper.isPositioned ? '' : 'animation: none;'}"
                {...rest}
                onfocus={handleFocus}
                {@attach presence.attach}
                {@attach track}
                {@attach dismissableLayer(() => ({
                    onDismiss: () => combobox.setOpen(false, 'outside-press'),
                    branches: () => [
                        combobox.inputElement,
                        combobox.inputGroupElement,
                        combobox.triggerElement,
                        combobox.clearElement,
                        combobox.chipsElement,
                    ],
                }))}
            >
                {@render children?.()}
            </div>
            {#if !combobox.inputInsidePopup}
                <!-- svelte-ignore a11y_click_events_have_key_events, a11y_interactive_supports_focus -->
                <span role="button" aria-label="Dismiss" style={VISUALLY_HIDDEN} onclick={dismiss}></span>
            {/if}
        </div>
    </Portal>
{/if}
