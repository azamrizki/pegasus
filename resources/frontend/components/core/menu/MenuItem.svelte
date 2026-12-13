<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { ITEM_SELECT, SELECTION_KEYS, composeEventHandlers } from '@/frontend/lib/core/composables/useMenu.svelte';

    import MenuItemImpl from './MenuItemImpl.svelte';
    import { getMenuContentContext, getMenuRootContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuItem: a click, Enter or Space selects it. `onSelect` gets a cancelable event; unless it
     * calls preventDefault the whole menu closes.
     */
    type Props = ComponentProps<typeof MenuItemImpl> & {
        onSelect?: (event: Event) => void;
    };

    /**
     * define props
     */
    let {
        disabled = false,
        onSelect,
        ref = $bindable(null),
        onclick,
        onpointerdown,
        onpointerup,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const root = getMenuRootContext();
    const content = getMenuContentContext();

    /**
     * define variable
     *
     * A press that started elsewhere (on the trigger that opened the menu) selects the item on release.
     */
    let isPointerDown = false;

    /**
     * fire the cancelable select event, then close the menu
     */
    function handleSelect() {
        const item = ref;
        if (disabled || !item) return;
        const event = new CustomEvent(ITEM_SELECT, { bubbles: true, cancelable: true });
        item.addEventListener(ITEM_SELECT, (selected) => onSelect?.(selected), { once: true });
        item.dispatchEvent(event);
        if (event.defaultPrevented) isPointerDown = false;
        else root.onClose();
    }

    /**
     * Enter and Space click the item, except a Space that continues a typeahead search
     */
    function handleKeyDown(event: KeyboardEvent) {
        if (disabled || event.target !== event.currentTarget) return;
        if (content.state.search !== '' && event.key === ' ') return;
        if (SELECTION_KEYS.includes(event.key)) {
            (event.currentTarget as HTMLElement).click();
            event.preventDefault();
        }
    }
</script>

<MenuItemImpl
    bind:ref
    {disabled}
    {...rest}
    onclick={composeEventHandlers(onclick, handleSelect)}
    onpointerdown={(event) => {
        onpointerdown?.(event);
        isPointerDown = true;
    }}
    onpointerup={composeEventHandlers(onpointerup, (event) => {
        if (!isPointerDown) (event.currentTarget as HTMLElement).click();
    })}
    onkeydown={composeEventHandlers(onkeydown, handleKeyDown)}
/>
