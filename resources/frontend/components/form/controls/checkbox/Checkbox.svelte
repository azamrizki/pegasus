<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import type { CheckedState } from '@/frontend/types/components/form/controls/checkbox';

    import { untrack } from 'svelte';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     *
     * `name`, `required` and `form` go to the hidden bubble input, which is what a <form> submits.
     */
    interface Props extends Omit<HTMLButtonAttributes, 'value' | 'children'> {
        checked?: CheckedState;
        defaultChecked?: CheckedState;
        onCheckedChange?: (checked: CheckedState) => void;
        required?: boolean;
        name?: string;
        value?: string;
        form?: string;
        ref?: HTMLButtonElement | null;
    }

    /**
     * define props
     */
    let {
        defaultChecked = false,
        checked = $bindable(defaultChecked),
        onCheckedChange,
        disabled,
        required,
        name,
        value = 'on',
        form,
        ref = $bindable(null),
        class: className,
        onclick,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define variable
     *
     * Like Radix, the bubble input is rendered until the button is mounted (so SSR markup submits),
     * then only when the checkbox sits inside a form or names one.
     */
    const initialChecked = untrack(() => checked);
    const dataState = $derived(checked === 'indeterminate' ? 'indeterminate' : checked ? 'checked' : 'unchecked');
    const isFormControl = $derived(ref ? !!form || !!ref.closest('form') : true);
    let bubbleInput = $state<HTMLInputElement | null>(null);
    let controlWidth = $state(0);
    let controlHeight = $state(0);
    let prevChecked = initialChecked;
    let bubbleClick = true;

    /**
     * define effect
     *
     * Mirrors the state on the hidden input and dispatches a click from it, so form listeners see the change.
     */
    $effect(() => {
        const current = checked;
        const changed = current !== prevChecked;
        prevChecked = current;
        if (!bubbleInput) return;
        bubbleInput.indeterminate = current === 'indeterminate';
        bubbleInput.checked = current === true;
        if (changed) bubbleInput.dispatchEvent(new Event('click', { bubbles: bubbleClick }));
        bubbleClick = true;
    });

    /**
     * set the state and notify the caller
     */
    function setChecked(next: CheckedState) {
        if (next === checked) return;
        checked = next;
        onCheckedChange?.(next);
    }

    /**
     * toggle on click; inside a form the click is stopped here and re-dispatched by the bubble input
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (event.defaultPrevented) return;
        const consumerStoppedPropagation = event.cancelBubble;
        bubbleClick = !consumerStoppedPropagation;
        setChecked(checked === 'indeterminate' ? true : !checked);
        if (bubbleInput && isFormControl && !consumerStoppedPropagation) event.stopPropagation();
    }

    /**
     * checkboxes don't activate on Enter (WAI-ARIA), only on Space
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented) return;
        if (event.key === 'Enter') event.preventDefault();
    }

    /**
     * restore the initial state when the owning form is reset
     */
    const resetWithForm: Attachment<HTMLButtonElement> = (node) => {
        const owner = node.form;
        if (!owner) return;
        const reset = () => setChecked(initialChecked);
        owner.addEventListener('reset', reset);
        return () => owner.removeEventListener('reset', reset);
    };
</script>

<button
    bind:this={ref}
    bind:offsetWidth={controlWidth}
    bind:offsetHeight={controlHeight}
    type="button"
    role="checkbox"
    aria-checked={checked === 'indeterminate' ? 'mixed' : checked}
    aria-required={required}
    data-state={dataState}
    data-disabled={disabled ? '' : undefined}
    data-slot="checkbox"
    class={['ui-checkbox', 'peer', className]}
    {disabled}
    {value}
    {...rest}
    onclick={handleClick}
    onkeydown={handleKeydown}
    {@attach resetWithForm}
>
    {#if checked === true || checked === 'indeterminate'}
        <span data-state={dataState} data-disabled={disabled ? '' : undefined} data-slot="checkbox-indicator" class="ui-checkbox-indicator" style:pointer-events="none">
            <Icon name={checked === 'indeterminate' ? 'minus' : 'check'} class="size-3.5" />
        </span>
    {/if}
</button>
{#if isFormControl}
    <input
        bind:this={bubbleInput}
        type="checkbox"
        aria-hidden="true"
        tabindex="-1"
        defaultChecked={initialChecked === true}
        {required}
        {disabled}
        {name}
        {value}
        {form}
        style:width={controlWidth ? `${controlWidth}px` : undefined}
        style:height={controlHeight ? `${controlHeight}px` : undefined}
        style:position="absolute"
        style:pointer-events="none"
        style:opacity="0"
        style:margin="0"
        style:transform="translateX(-100%)"
    />
{/if}
