<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { createAttachmentKey } from 'svelte/attachments';
    import { composeEventHandlers, focusFirst, whenMouse } from '@/frontend/lib/core/composables/useMenu.svelte';

    import { getMenuContentContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuItemImpl + RovingFocusGroup.Item: a collection item that highlights on focus, takes focus
     * when the pointer moves over it, and moves focus with the arrow keys. `child` replaces `asChild`.
     */
    interface Props extends HTMLAttributes<HTMLElement> {
        disabled?: boolean;
        /** text used by typeahead (defaults to the item's text content) */
        textValue?: string;
        ref?: HTMLElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        disabled = false,
        textValue,
        ref = $bindable(null),
        onpointermove,
        onpointerleave,
        onfocus,
        onblur,
        onkeydown,
        onmousedown,
        child,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const content = getMenuContentContext();

    /**
     * define variable
     */
    const id = $props.id();
    const attachKey = createAttachmentKey();
    let isFocused = $state(false);

    const itemProps = $derived({
        'role': 'menuitem',
        'data-highlighted': isFocused ? '' : undefined,
        'aria-disabled': disabled || undefined,
        'data-disabled': disabled ? '' : undefined,
        ...rest,
        'tabindex': content.state.currentItemId === id ? 0 : -1,
        'data-orientation': 'vertical',
        'data-radix-collection-item': '',
        'onpointermove': composeEventHandlers(onpointermove, whenMouse(handlePointerMove)),
        'onpointerleave': composeEventHandlers(onpointerleave, whenMouse(handlePointerLeave)),
        'onfocus': composeEventHandlers(onfocus, handleFocus),
        'onblur': composeEventHandlers(onblur, () => (isFocused = false)),
        'onkeydown': composeEventHandlers(onkeydown, handleKeyDown),
        'onmousedown': composeEventHandlers(onmousedown, handleMouseDown),
        [attachKey]: register,
    });

    /**
     * add the element to the content's collection and keep `ref` in sync
     */
    function register(node: HTMLElement) {
        ref = node;
        const remove = content.state.register({ id, node, disabled: () => disabled, textValue: () => textValue });
        return () => {
            remove();
            if (ref === node) ref = null;
        };
    }

    /**
     * the pointer moving over an item focuses it, unless it heads for an open submenu
     */
    function handlePointerMove(event: PointerEvent) {
        if (disabled) {
            content.state.onItemLeave(event);
            return;
        }
        content.state.onItemEnter(event);
        if (!event.defaultPrevented) (event.currentTarget as HTMLElement).focus({ preventScroll: true });
    }

    /**
     * the pointer leaving gives focus back to the content
     */
    function handlePointerLeave(event: PointerEvent) {
        content.state.onItemLeave(event);
    }

    /**
     * a focused item is highlighted and becomes the roving tab stop
     */
    function handleFocus() {
        isFocused = true;
        content.state.currentItemId = id;
    }

    /**
     * a disabled item must not take focus on click; any other becomes the tab stop
     */
    function handleMouseDown(event: MouseEvent) {
        if (disabled) event.preventDefault();
        else content.state.currentItemId = id;
    }

    /**
     * RovingFocusGroupItem: ArrowUp/ArrowDown move, Home/PageUp go to the first item, End/PageDown to the last
     */
    function handleKeyDown(event: KeyboardEvent) {
        if (event.target !== event.currentTarget) return;
        const intent = {
            ArrowUp: 'prev',
            ArrowDown: 'next',
            PageUp: 'first',
            Home: 'first',
            PageDown: 'last',
            End: 'last',
        }[event.key];
        if (intent === undefined) return;
        if (event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
        event.preventDefault();
        let candidates = content.state.getCandidates();
        if (intent === 'last') candidates.reverse();
        else if (intent === 'prev' || intent === 'next') {
            if (intent === 'prev') candidates.reverse();
            const index = candidates.indexOf(event.currentTarget as HTMLElement);
            candidates = content.loop
                ? [...candidates.slice(index + 1), ...candidates.slice(0, index + 1)]
                : candidates.slice(index + 1);
        }
        setTimeout(() => focusFirst(candidates));
    }
</script>

{#if child}
    {@render child({ props: itemProps })}
{:else}
    <div {...itemProps}>
        {@render children?.()}
    </div>
{/if}
