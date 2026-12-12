<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { createAttachmentKey } from 'svelte/attachments';
    import { Icon } from '@/frontend/components/ui/icon';

    import { VISUALLY_HIDDEN_STYLE, navigationMenuTriggerStyle, whenMouse } from '@/frontend/lib/ui/navigation-menu/utils';

    import { getFocusGroupContext, getNavigationMenuContext, getNavigationMenuItemContext } from '@/frontend/lib/ui/navigation-menu/context';

    /**
     * define types
     *
     * `child` replaces Radix's `asChild`: it receives the trigger's props (their attachment registers the element).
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
        disabled,
        ref = $bindable(null),
        class: className,
        child,
        children,
        onpointerenter,
        onpointermove,
        onpointerleave,
        onclick,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const menu = getNavigationMenuContext();
    const item = getNavigationMenuItemContext();
    const group = getFocusGroupContext();

    /**
     * define variable
     *
     * The pointer flags are only read by handlers: plain variables, like Radix's refs.
     */
    const open = $derived(item.value === menu.value);
    const triggerId = $derived(`${menu.baseId}-trigger-${item.value}`);
    const contentId = $derived(`${menu.baseId}-content-${item.value}`);
    let hasPointerMoveOpened = false;
    let wasClickClose = false;

    const track: Attachment<HTMLElement> = (node) => {
        item.trigger = node;
        const unregister = menu.registerTrigger({ value: item.value, node });
        const leave = group.item(node);
        return () => {
            unregister();
            leave?.();
            if (item.trigger === node) item.trigger = null;
        };
    };

    /** one key for the component's lifetime, so the attachment isn't re-run on every state change */
    const trackKey = createAttachmentKey();

    const triggerProps = $derived({
        'id': triggerId,
        disabled,
        'data-disabled': disabled ? '' : undefined,
        'data-state': open ? 'open' : 'closed',
        'aria-expanded': open,
        'aria-controls': open ? contentId : undefined,
        'data-slot': 'navigation-menu-trigger',
        ...rest,
        'onpointerenter': handlePointerEnter,
        'onpointermove': handlePointerMove,
        'onpointerleave': handlePointerLeave,
        'onclick': handleClick,
        'onkeydown': handleKeydown,
        [trackKey]: track,
    } as HTMLButtonAttributes);

    /**
     * a new hover may open the item again after a click or Escape closed it
     */
    function handlePointerEnter(event: PointerEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onpointerenter?.(event);
        if (event.defaultPrevented) return;
        wasClickClose = false;
        item.wasEscapeClose = false;
    }

    /**
     * open on hover (after the root's delay), once per hover
     */
    function handlePointerMove(event: PointerEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onpointermove?.(event);
        if (event.defaultPrevented) return;
        whenMouse(() => {
            if (disabled || wasClickClose || item.wasEscapeClose || hasPointerMoveOpened) return;
            menu.onTriggerEnter(item.value);
            hasPointerMoveOpened = true;
        })(event);
    }

    /**
     * start closing when the mouse leaves
     */
    function handlePointerLeave(event: PointerEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onpointerleave?.(event);
        if (event.defaultPrevented) return;
        whenMouse(() => {
            if (disabled) return;
            menu.onTriggerLeave();
            hasPointerMoveOpened = false;
        })(event);
    }

    /**
     * toggle the item; a click that closed it stops the hover from reopening it
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (event.defaultPrevented) return;
        const wasOpen = open;
        menu.onItemSelect(item.value);
        wasClickClose = wasOpen;
    }

    /**
     * ArrowDown (horizontal) or the inline-end arrow (vertical) enters the open content, then the focus group moves
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onkeydown?.(event);
        if (!event.defaultPrevented) {
            const verticalEntryKey = menu.dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
            const entryKey = menu.orientation === 'horizontal' ? 'ArrowDown' : verticalEntryKey;
            if (open && event.key === entryKey) {
                item.onEntryKeyDown();
                event.preventDefault();
            }
        }
        if (!event.defaultPrevented) group.onkeydown(event);
    }

    /**
     * Tab from the trigger enters the content first; Shift+Tab from outside enters it from its end
     */
    function handleProxyFocus(event: FocusEvent) {
        const previous = event.relatedTarget as Node | null;
        const wasTriggerFocused = previous === item.trigger;
        const wasFocusFromContent = item.content?.contains(previous) ?? false;
        if (wasTriggerFocused || !wasFocusFromContent) item.onFocusProxyEnter(wasTriggerFocused ? 'start' : 'end');
    }

    /**
     * register the focus proxy with the item
     */
    const proxy: Attachment<HTMLElement> = (node) => {
        item.focusProxy = node;
        return () => {
            if (item.focusProxy === node) item.focusProxy = null;
        };
    };
</script>

{#if child}
    {@render child({ props: { ...triggerProps, class: ['ui-navigation-menu-trigger', navigationMenuTriggerStyle(), className] } })}
{:else}
    <button bind:this={ref} {...triggerProps} class={['ui-navigation-menu-trigger', navigationMenuTriggerStyle(), className]}>
        {@render children?.()}{' '}<Icon name="chevron-down" class="ui-navigation-menu-trigger-icon" aria-hidden="true" />
    </button>
{/if}
{#if open}
    <!-- svelte-ignore a11y_no_noninteractive_tabindex -->
    <span aria-hidden="true" tabindex="0" style={VISUALLY_HIDDEN_STYLE} onfocus={handleProxyFocus} {@attach proxy}></span>
    {#if menu.viewport}
        <span aria-owns={contentId}></span>
    {/if}
{/if}
