<script lang="ts">
    /**
     * define import
     */
    import type { HTMLInputAttributes } from 'svelte/elements';

    import { tick } from 'svelte';
    import { Icon } from '@/frontend/components/ui/icon';

    import { getCommandContext } from '@/frontend/lib/ui/command/context';

    /**
     * define types
     *
     * `value` is the search. Bind it (or pass it) to control the search; leave it out and the root keeps it.
     */
    interface Props extends Omit<HTMLInputAttributes, 'value' | 'type'> {
        value?: string;
        onValueChange?: (search: string) => void;
        ref?: HTMLInputElement | null;
    }

    /**
     * define props
     */
    let { value = $bindable(), onValueChange, autofocus = false, ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define injection
     */
    const command = getCommandContext();

    /**
     * define effect
     *
     * A controlled search pushes every change of `value` into the root, which filters and sorts (cmdk).
     */
    $effect(() => {
        if (value != null) command.setSearch(value);
    });

    /**
     * React's autoFocus focuses on mount unconditionally; Svelte's `autofocus` skips it when something else
     * already has focus (a menu's sub trigger, for example), so the input does it itself. It waits for the
     * current flush so an enclosing focus scope (a submenu's) has mounted and paused its parent's trap.
     */
    function autoFocus(node: HTMLInputElement) {
        if (autofocus) tick().then(() => node.focus());
    }

    /**
     * typing updates the controlled value, or the root's own search when uncontrolled
     */
    function handleInput(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        const next = event.currentTarget.value;
        if (value != null) value = next;
        else command.setSearch(next);
        onValueChange?.(next);
    }
</script>

<div data-slot="command-input-wrapper" class="ui-command-input-wrapper">
    <Icon name="search" class="ui-command-input-icon" />
    <input
        bind:this={ref}
        data-slot="command-input"
        class={['ui-command-input', className]}
        {...rest}
        {...{ 'cmdk-input': '' }}
        autocomplete="off"
        autocorrect="off"
        spellcheck="false"
        aria-autocomplete="list"
        role="combobox"
        aria-expanded="true"
        aria-controls={command.listId}
        aria-labelledby={command.labelId}
        aria-activedescendant={command.selectedItemId}
        id={command.inputId}
        type="text"
        value={value ?? command.search}
        oninput={handleInput}
        {@attach autoFocus}
    />
</div>
