<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { createAttachmentKey } from 'svelte/attachments';
    import { getMenuContext } from '@/frontend/components/core/menu';
    import { composeEventHandlers } from '@/frontend/lib/core/composables/useMenu.svelte';

    import { getDropdownMenuContext } from '@/frontend/lib/ui/dropdown-menu/context';

    /**
     * define types
     *
     * Radix's DropdownMenu.Trigger: opens on a left-button pointerdown (not on click) and on Enter, Space or
     * ArrowDown. `child` replaces `asChild`; its props carry an attachment so the child element still
     * anchors the menu and gets focus back on close.
     */
    interface Props extends HTMLButtonAttributes {
        ref?: HTMLButtonElement | null;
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
        child,
        children,
        onpointerdown,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const dropdown = getDropdownMenuContext();
    const menu = getMenuContext();

    /**
     * define variable
     */
    const attachKey = createAttachmentKey();

    const triggerProps = $derived({
        'type': 'button',
        'id': dropdown.triggerId,
        'aria-haspopup': 'menu',
        'aria-expanded': dropdown.open,
        'aria-controls': dropdown.open ? dropdown.contentId : undefined,
        'data-state': dropdown.open ? 'open' : 'closed',
        'data-disabled': disabled ? '' : undefined,
        disabled,
        'data-slot': 'dropdown-menu-trigger',
        ...rest,
        'onpointerdown': composeEventHandlers(onpointerdown, handlePointerDown),
        'onkeydown': composeEventHandlers(onkeydown, handleKeyDown),
        [attachKey]: track,
    } as HTMLButtonAttributes);

    /**
     * the trigger anchors the menu and is where focus returns
     */
    function track(node: HTMLElement) {
        dropdown.trigger = node;
        const detach = menu.popper.anchor(node);
        return () => {
            detach?.();
            if (dropdown.trigger === node) dropdown.trigger = null;
        };
    }

    /**
     * a left-button press toggles the menu; opening keeps focus off the trigger so the content gets it
     */
    function handlePointerDown(event: PointerEvent) {
        if (!disabled && event.button === 0 && event.ctrlKey === false) {
            const wasOpen = dropdown.open;
            dropdown.setOpen(!wasOpen);
            if (!wasOpen) event.preventDefault();
        }
    }

    /**
     * Enter and Space toggle, ArrowDown opens
     */
    function handleKeyDown(event: KeyboardEvent) {
        if (disabled) return;
        if (['Enter', ' '].includes(event.key)) dropdown.setOpen(!dropdown.open);
        if (event.key === 'ArrowDown') dropdown.setOpen(true);
        if (['Enter', ' ', 'ArrowDown'].includes(event.key)) event.preventDefault();
    }
</script>

{#if child}
    {@render child({ props: triggerProps as Record<string, unknown> })}
{:else}
    <button bind:this={ref} {...triggerProps} class={['ui-dropdown-menu-trigger', className]}>
        {@render children?.()}
    </button>
{/if}
