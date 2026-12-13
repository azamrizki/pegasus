<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { onDestroy } from 'svelte';
    import { getMenuContext } from '@/frontend/components/core/menu';
    import { composeEventHandlers, whenTouchOrPen } from '@/frontend/lib/core/composables/useMenu.svelte';

    import { getContextMenuContext } from '@/frontend/lib/ui/context-menu/context';

    /**
     * define types
     *
     * Radix's ContextMenu.Trigger: a <span> that opens the menu at the pointer on `contextmenu`, or after a
     * 700 ms long press with touch or pen. The menu is anchored to that point (a virtual anchor).
     */
    interface Props extends HTMLAttributes<HTMLSpanElement> {
        disabled?: boolean;
        ref?: HTMLSpanElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        disabled = false,
        ref = $bindable(null),
        class: className,
        style,
        child,
        children,
        oncontextmenu,
        onpointerdown,
        onpointermove,
        onpointercancel,
        onpointerup,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const contextMenu = getContextMenuContext();
    const menu = getMenuContext();

    /**
     * define variable
     */
    let longPressTimer = 0;

    const triggerProps = $derived({
        'data-state': contextMenu.open ? 'open' : 'closed',
        'data-disabled': disabled ? '' : undefined,
        'data-slot': 'context-menu-trigger',
        ...rest,
        'style': `-webkit-touch-callout: none;${style ? ` ${style}` : ''}`,
        'oncontextmenu': disabled ? oncontextmenu : composeEventHandlers(oncontextmenu, handleContextMenu),
        'onpointerdown': disabled
            ? onpointerdown
            : composeEventHandlers(onpointerdown, whenTouchOrPen(handleLongPressStart)),
        'onpointermove': disabled ? onpointermove : composeEventHandlers(onpointermove, whenTouchOrPen(clearLongPress)),
        'onpointercancel': disabled
            ? onpointercancel
            : composeEventHandlers(onpointercancel, whenTouchOrPen(clearLongPress)),
        'onpointerup': disabled ? onpointerup : composeEventHandlers(onpointerup, whenTouchOrPen(clearLongPress)),
    } as HTMLAttributes<HTMLSpanElement>);

    /**
     * open the menu at the pointer: the popper anchors to a zero-size box at that point
     */
    function handleOpen(event: MouseEvent) {
        const { clientX: x, clientY: y } = event;
        menu.popper.virtualAnchor = { getBoundingClientRect: () => DOMRect.fromRect({ width: 0, height: 0, x, y }) };
        contextMenu.setOpen(true);
    }

    /**
     * stop a pending long press
     */
    function clearLongPress() {
        clearTimeout(longPressTimer);
    }

    /**
     * the native context menu is replaced by ours
     */
    function handleContextMenu(event: MouseEvent) {
        clearLongPress();
        handleOpen(event);
        event.preventDefault();
    }

    /**
     * touch/pen: a press closes an open menu and starts the long-press timer
     */
    function handleLongPressStart(event: PointerEvent) {
        clearLongPress();
        if (contextMenu.open) contextMenu.setOpen(false);
        longPressTimer = window.setTimeout(() => handleOpen(event), 700);
    }

    onDestroy(clearLongPress);
</script>

{#if child}
    {@render child({ props: triggerProps as Record<string, unknown> })}
{:else}
    <span bind:this={ref} {...triggerProps} class={['ui-context-menu-trigger', className]}>
        {@render children?.()}
    </span>
{/if}
