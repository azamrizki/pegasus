<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { createAttachmentKey } from 'svelte/attachments';
    import { getMenuContext } from '@/frontend/components/core/menu';
    import { composeEventHandlers } from '@/frontend/lib/core/composables/useMenu.svelte';

    import { getMenubarContext, getMenubarMenuContext } from '@/frontend/lib/ui/menubar/context';

    /**
     * define types
     *
     * Radix's Menubar.Trigger: a roving focus item of the bar. Pressing it opens its menu (pressing it again
     * closes it); while a menu is open, hovering another trigger switches to that menu.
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
        onpointerenter,
        onkeydown,
        onfocus,
        onblur,
        onmousedown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const menubar = getMenubarContext();
    const menubarMenu = getMenubarMenuContext();
    const menu = getMenuContext();

    /**
     * define initialization
     */
    const item = menubar.group.item({ id: menubarMenu.value, focusable: () => !disabled, active: () => false });

    /**
     * define variable
     */
    const attachKey = createAttachmentKey();
    let isFocused = $state(false);
    const open = $derived(menubar.value === menubarMenu.value);

    const triggerProps = $derived({
        'type': 'button',
        'role': 'menuitem',
        'id': menubarMenu.triggerId,
        'aria-haspopup': 'menu',
        'aria-expanded': open,
        'aria-controls': open ? menubarMenu.contentId : undefined,
        'data-highlighted': isFocused ? '' : undefined,
        'data-state': open ? 'open' : 'closed',
        'data-disabled': disabled ? '' : undefined,
        disabled,
        'data-slot': 'menubar-trigger',
        ...rest,
        'tabindex': item.tabIndex,
        'data-orientation': menubar.group.orientation,
        'data-radix-collection-item': '',
        'onpointerdown': composeEventHandlers(onpointerdown, handlePointerDown),
        'onpointerenter': composeEventHandlers(onpointerenter, handlePointerEnter),
        'onkeydown': composeEventHandlers(composeEventHandlers(onkeydown, handleKeyDown), item.onkeydown),
        'onfocus': composeEventHandlers(onfocus, handleFocus),
        'onblur': composeEventHandlers(onblur, () => (isFocused = false)),
        'onmousedown': composeEventHandlers(onmousedown, item.onmousedown),
        [attachKey]: track,
    } as HTMLButtonAttributes);

    /**
     * register with the roving group, anchor the menu, and remember the element for focus return
     */
    function track(node: HTMLElement) {
        menubarMenu.trigger = node;
        const detachItem = item.attach(node);
        const detachAnchor = menu.popper.anchor(node);
        return () => {
            detachItem?.();
            detachAnchor?.();
            if (menubarMenu.trigger === node) menubarMenu.trigger = null;
        };
    }

    /**
     * A left-button press opens the menu, or closes it when it is already open. (Radix closes it through
     * the outside-press of the open content, which the shared layer reports before this handler runs.)
     */
    function handlePointerDown(event: PointerEvent) {
        if (!disabled && event.button === 0 && event.ctrlKey === false) {
            if (open) menubar.onMenuClose();
            else {
                menubar.onMenuOpen(menubarMenu.value);
                event.preventDefault();
            }
        }
    }

    /**
     * while another menu is open, hovering switches to this one
     */
    function handlePointerEnter() {
        const menubarOpen = Boolean(menubar.value);
        if (menubarOpen && !open) {
            menubar.onMenuOpen(menubarMenu.value);
            menubarMenu.trigger?.focus();
        }
    }

    /**
     * a focused trigger is highlighted and becomes the bar's tab stop
     */
    function handleFocus() {
        isFocused = true;
        item.onfocus();
    }

    /**
     * Enter and Space toggle, ArrowDown opens; the first item then takes focus
     */
    function handleKeyDown(event: KeyboardEvent) {
        if (disabled) return;
        if (['Enter', ' '].includes(event.key)) menubar.onMenuToggle(menubarMenu.value);
        if (event.key === 'ArrowDown') menubar.onMenuOpen(menubarMenu.value);
        if (['Enter', ' ', 'ArrowDown'].includes(event.key)) {
            menubarMenu.wasKeyboardTriggerOpen = true;
            event.preventDefault();
        }
    }
</script>

{#if child}
    {@render child({ props: triggerProps as Record<string, unknown> })}
{:else}
    <button bind:this={ref} {...triggerProps} class={['ui-menubar-trigger', className]}>
        {@render children?.()}
    </button>
{/if}
