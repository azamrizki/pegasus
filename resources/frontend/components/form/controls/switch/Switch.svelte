<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { untrack } from 'svelte';

    /**
     * define types
     *
     * `name`, `required` and `form` go to the hidden bubble input, which is what a <form> submits.
     */
    interface Props extends Omit<HTMLButtonAttributes, 'value' | 'children'> {
        checked?: boolean;
        defaultChecked?: boolean;
        onCheckedChange?: (checked: boolean) => void;
        size?: 'sm' | 'default';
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
        size = 'default',
        disabled,
        required,
        name,
        value = 'on',
        form,
        ref = $bindable(null),
        class: className,
        onclick,
        ...rest
    }: Props = $props();

    /**
     * define variable
     *
     * Like Radix, the bubble input is rendered until the button is mounted (so SSR markup submits),
     * then only when the switch sits inside a form or names one.
     */
    const initialChecked = untrack(() => checked);
    const dataState = $derived(checked ? 'checked' : 'unchecked');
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
        bubbleInput.checked = current;
        if (changed) bubbleInput.dispatchEvent(new Event('click', { bubbles: bubbleClick }));
        bubbleClick = true;
    });

    /**
     * set the state and notify the caller
     */
    function setChecked(next: boolean) {
        if (next === checked) return;
        checked = next;
        onCheckedChange?.(next);
    }

    /**
     * toggle on click (Space and Enter both click a button); inside a form the click is re-dispatched by the bubble input
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (event.defaultPrevented) return;
        const consumerStoppedPropagation = event.cancelBubble;
        bubbleClick = !consumerStoppedPropagation;
        setChecked(!checked);
        if (bubbleInput && isFormControl && !consumerStoppedPropagation) event.stopPropagation();
    }

    /**
     * restore the initial state when the owning form (or the one named by `form`) is reset
     */
    const resetWithForm: Attachment<HTMLButtonElement> = (node) => {
        const owner = form ? node.ownerDocument.getElementById(form) : node.form;
        if (!(owner instanceof HTMLFormElement)) return;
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
    role="switch"
    aria-checked={checked}
    aria-required={required}
    data-state={dataState}
    data-disabled={disabled ? '' : undefined}
    data-slot="switch"
    data-size={size}
    class={['ui-switch', 'peer', 'group/switch', className]}
    {disabled}
    {value}
    {...rest}
    onclick={handleClick}
    {@attach resetWithForm}
>
    <span data-state={dataState} data-disabled={disabled ? '' : undefined} data-slot="switch-thumb" class="ui-switch-thumb"></span>
</button>
{#if isFormControl}
    <input
        bind:this={bubbleInput}
        type="checkbox"
        aria-hidden="true"
        tabindex="-1"
        defaultChecked={initialChecked}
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
