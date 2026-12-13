<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getCommandContext, getCommandGroupContext } from '@/frontend/lib/ui/command/context';

    /**
     * define types
     *
     * Without a `value`, the item's value is its trimmed text content (cmdk). `onSelect` runs on click and on
     * Enter while the item is highlighted.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        value?: string;
        keywords?: string[];
        disabled?: boolean;
        forceMount?: boolean;
        onSelect?: (value: string) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        value: valueProp,
        keywords = [],
        disabled = false,
        forceMount: forceMountProp,
        onSelect,
        ref = $bindable(null),
        class: className,
        children,
        onpointermove,
        onclick,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const command = getCommandContext();
    const group = getCommandGroupContext();

    /**
     * define variable
     */
    const id = $props.id();
    let textValue = $state('');
    const itemValue = $derived(valueProp !== undefined ? valueProp.trim() : textValue);
    const forceMount = $derived(forceMountProp ?? group?.forceMount ?? false);
    const selected = $derived(!!command.value && command.value === itemValue);
    const render = $derived(forceMount || !command.shouldFilter || !command.search || command.isItemVisible(id));

    /**
     * report the value (text content when no `value` is given) and keywords to the root while rendered.
     * The text can only be read from the DOM, hence the write from an attachment.
     */
    const trackValue: Attachment<HTMLDivElement> = (node) => {
        const next = valueProp !== undefined ? valueProp.trim() : (node.textContent?.trim() ?? '');
        if (valueProp === undefined) textValue = next;
        command.setItemValue(
            id,
            next,
            keywords.map((keyword) => keyword.trim()),
        );
    };

    /**
     * listen for the root's Enter (cmdk's `cmdk-item-select` event) while enabled
     */
    const listenSelect: Attachment<HTMLDivElement> = (node) => {
        if (disabled) return;
        node.addEventListener('cmdk-item-select', handleSelect);
        return () => node.removeEventListener('cmdk-item-select', handleSelect);
    };

    /**
     * define effect
     *
     * Items register with the root for filtering while mounted, unless force-mounted (cmdk).
     */
    $effect(() => {
        if (!forceMount) return command.registerItem(id, group?.id);
    });

    /**
     * highlight this item and run the consumer's onSelect
     */
    function handleSelect() {
        command.select(itemValue, true);
        onSelect?.(itemValue);
    }

    /**
     * the pointer highlights the item, unless pointer selection is off
     */
    function handlePointerMove(event: PointerEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onpointermove?.(event);
        if (!disabled && !command.disablePointerSelection) command.select(itemValue, true);
    }

    /**
     * a click selects the item
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onclick?.(event);
        if (!disabled) handleSelect();
    }
</script>

{#if render}
    <div
        bind:this={ref}
        data-slot="command-item"
        class={['ui-command-item', className]}
        {...rest}
        {id}
        {...{ 'cmdk-item': '' }}
        role="option"
        aria-disabled={disabled ? 'true' : 'false'}
        aria-selected={selected ? 'true' : 'false'}
        data-disabled={disabled ? 'true' : 'false'}
        data-selected={selected ? 'true' : 'false'}
        data-value={itemValue}
        onpointermove={handlePointerMove}
        onclick={handleClick}
        {@attach trackValue}
        {@attach listenSelect}
    >
        {@render children?.()}
    </div>
{/if}
