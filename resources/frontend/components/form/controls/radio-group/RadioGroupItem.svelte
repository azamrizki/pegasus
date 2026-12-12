<script lang="ts">
    /**
     * define import
     */
    import type { HTMLButtonAttributes } from 'svelte/elements';

    import { untrack } from 'svelte';
    import { Icon } from '@/frontend/components/ui/icon';
    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';
    import { getRadioGroupContext } from '@/frontend/lib/form/controls/radio-group/context';

    /**
     * define types
     *
     * `form` goes to the hidden radio input, which is what a <form> submits.
     */
    interface Props extends Omit<HTMLButtonAttributes, 'value' | 'children'> {
        value: string;
        form?: string;
        ref?: HTMLButtonElement | null;
    }

    /**
     * define props
     */
    let { value, disabled = false, form, ref = $bindable(null), class: className, onclick, onkeydown, onfocus, onmousedown, ...rest }: Props = $props();

    /**
     * define injection
     */
    const radioGroup = getRadioGroupContext();

    /**
     * define variable
     *
     * Like Radix, the bubble input is rendered until the button is mounted (so SSR markup submits),
     * then only when the radio sits inside a form or names one.
     */
    const id = $props.id();
    const checked = $derived(radioGroup.value === value);
    const isDisabled = $derived(radioGroup.disabled || disabled);
    const initialChecked = untrack(() => checked);
    const isFormControl = $derived(ref ? !!form || !!ref.closest('form') : true);
    let bubbleInput = $state<HTMLInputElement | null>(null);
    let controlWidth = $state(0);
    let controlHeight = $state(0);
    let prevChecked = initialChecked;
    let bubbleClick = true;
    let arrowKeyPressed = false;

    /**
     * define initialization
     */
    const item = radioGroup.group.item({ id, focusable: () => !isDisabled, active: () => checked });
    const indicator = usePresence(() => checked);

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
     * remember whether an arrow key is down, so the focus it moves here also checks this radio
     */
    function trackArrowKeys(event: KeyboardEvent) {
        arrowKeyPressed = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key);
    }

    /**
     * check on click; inside a form the click is stopped here and re-dispatched by the bubble input
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (event.defaultPrevented) return;
        if (!checked) radioGroup.select(value);
        if (!isFormControl || !bubbleInput) return;
        const consumerStoppedPropagation = event.cancelBubble;
        bubbleClick = !consumerStoppedPropagation;
        if (!consumerStoppedPropagation) event.stopPropagation();
    }

    /**
     * radios don't activate on Enter (WAI-ARIA); arrows rove and check
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented) return;
        if (event.key === 'Enter') event.preventDefault();
        item.onkeydown(event);
    }

    /**
     * focus moved here by an arrow key checks the radio (through a click, like Radix)
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onfocus?.(event);
        if (event.defaultPrevented) return;
        if (arrowKeyPressed) event.currentTarget.click();
        item.onfocus();
    }

    /**
     * a click makes the radio the group's tab stop
     */
    function handleMousedown(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onmousedown?.(event);
        if (!event.defaultPrevented) item.onmousedown(event);
    }
</script>

<svelte:document onkeydown={trackArrowKeys} onkeyup={() => (arrowKeyPressed = false)} />

<button
    bind:this={ref}
    bind:offsetWidth={controlWidth}
    bind:offsetHeight={controlHeight}
    type="button"
    role="radio"
    aria-checked={checked}
    data-state={checked ? 'checked' : 'unchecked'}
    data-disabled={isDisabled ? '' : undefined}
    disabled={isDisabled}
    {value}
    tabindex={item.tabIndex}
    data-orientation={radioGroup.group.orientation}
    data-slot="radio-group-item"
    class={['ui-radio-group-item', className]}
    {...rest}
    onclick={handleClick}
    onkeydown={handleKeydown}
    onfocus={handleFocus}
    onmousedown={handleMousedown}
    {@attach item.attach}
>
    {#if indicator.isPresent}
        <span data-state={checked ? 'checked' : 'unchecked'} data-disabled={isDisabled ? '' : undefined} data-slot="radio-group-indicator" class="ui-radio-group-indicator" {@attach indicator.attach}>
            <Icon name="circle" class="ui-radio-group-indicator-icon" />
        </span>
    {/if}
</button>
{#if isFormControl}
    <input
        bind:this={bubbleInput}
        type="radio"
        aria-hidden="true"
        tabindex="-1"
        defaultChecked={initialChecked}
        name={radioGroup.name}
        {value}
        required={radioGroup.required}
        disabled={isDisabled}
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
