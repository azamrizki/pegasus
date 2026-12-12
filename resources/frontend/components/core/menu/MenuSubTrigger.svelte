<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { onDestroy } from 'svelte';
    import { SUB_OPEN_KEYS, composeEventHandlers, whenMouse } from '@/frontend/lib/core/composables/useMenu.svelte';

    import MenuItemImpl from './MenuItemImpl.svelte';
    import { getMenuContentContext, getMenuContext, getMenuRootContext, getMenuSubContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuSubTrigger: an item that opens its submenu on hover (after 100 ms), click, Enter, Space or
     * ArrowRight, and anchors the submenu's popper.
     */
    type Props = ComponentProps<typeof MenuItemImpl>;

    /**
     * define props
     */
    let {
        disabled = false,
        ref = $bindable(null),
        onclick,
        onpointermove,
        onpointerleave,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const root = getMenuRootContext();
    const menu = getMenuContext();
    const sub = getMenuSubContext();
    const content = getMenuContentContext();

    /**
     * define variable
     */
    let openTimer: number | null = null;

    /**
     * cancel a pending hover open
     */
    function clearOpenTimer() {
        if (openTimer) clearTimeout(openTimer);
        openTimer = null;
    }

    /**
     * the trigger element anchors the submenu and is where ArrowLeft brings focus back
     */
    function track(node: HTMLElement) {
        sub.trigger = node;
        const detach = menu.popper.anchor(node);
        return () => {
            detach?.();
            if (sub.trigger === node) sub.trigger = null;
        };
    }

    /**
     * a click focuses the trigger and opens the submenu
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLElement }) {
        onclick?.(event);
        if (disabled || event.defaultPrevented) return;
        event.currentTarget.focus();
        if (!menu.open) menu.setOpen(true);
    }

    /**
     * hovering opens the submenu after 100 ms
     */
    function handlePointerMove(event: PointerEvent) {
        content.state.onItemEnter(event);
        if (event.defaultPrevented) return;
        if (!disabled && !menu.open && !openTimer) {
            content.state.setGraceIntent(null);
            openTimer = window.setTimeout(() => {
                menu.setOpen(true);
                clearOpenTimer();
            }, 100);
        }
    }

    /**
     * leaving towards the open submenu draws the grace triangle that keeps it open for 300 ms
     */
    function handlePointerLeave(event: PointerEvent) {
        clearOpenTimer();
        const contentRect = menu.content?.getBoundingClientRect();
        if (contentRect) {
            const side = menu.content?.dataset.side as 'left' | 'right';
            const rightSide = side === 'right';
            const bleed = rightSide ? -5 : 5;
            const contentNearEdge = contentRect[rightSide ? 'left' : 'right'];
            const contentFarEdge = contentRect[rightSide ? 'right' : 'left'];
            content.state.setGraceIntent({
                area: [
                    { x: event.clientX + bleed, y: event.clientY },
                    { x: contentNearEdge, y: contentRect.top },
                    { x: contentFarEdge, y: contentRect.top },
                    { x: contentFarEdge, y: contentRect.bottom },
                    { x: contentNearEdge, y: contentRect.bottom },
                ],
                side,
            });
            clearTimeout(content.state.pointerGraceTimer);
            content.state.pointerGraceTimer = window.setTimeout(() => content.state.setGraceIntent(null), 300);
        } else {
            content.state.onTriggerLeave(event);
            if (event.defaultPrevented) return;
            content.state.setGraceIntent(null);
        }
    }

    /**
     * Enter, Space and ArrowRight (ArrowLeft in rtl) open the submenu and move focus into it
     */
    function handleKeyDown(event: KeyboardEvent) {
        if (disabled || event.target !== event.currentTarget) return;
        if (content.state.search !== '' && event.key === ' ') return;
        if (SUB_OPEN_KEYS[root.dir].includes(event.key)) {
            menu.setOpen(true);
            menu.content?.focus();
            event.preventDefault();
        }
    }

    onDestroy(() => {
        clearOpenTimer();
        clearTimeout(content.state.pointerGraceTimer);
        content.state.setGraceIntent(null);
    });
</script>

<MenuItemImpl
    bind:ref
    id={sub.triggerId}
    aria-haspopup="menu"
    aria-expanded={menu.open}
    aria-controls={menu.open ? sub.contentId : undefined}
    data-state={menu.open ? 'open' : 'closed'}
    {disabled}
    {...rest}
    onclick={handleClick}
    onpointermove={composeEventHandlers(onpointermove, whenMouse(handlePointerMove))}
    onpointerleave={composeEventHandlers(onpointerleave, whenMouse(handlePointerLeave))}
    onkeydown={composeEventHandlers(onkeydown, handleKeyDown)}
    {@attach track}
/>
