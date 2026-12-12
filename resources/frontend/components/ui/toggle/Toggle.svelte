<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import type { ToggleVariant, ToggleSize } from '@/frontend/types/components/ui/toggle';

    /**
     * define types
     */
    interface Props extends HTMLButtonAttributes {
        variant?: ToggleVariant;
        size?: ToggleSize;
        pressed?: boolean;
        defaultPressed?: boolean;
        onPressedChange?: (pressed: boolean) => void;
        ref?: HTMLButtonElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        variant = 'default',
        size = 'default',
        defaultPressed = false,
        pressed = $bindable(defaultPressed),
        onPressedChange,
        disabled,
        ref = $bindable(null),
        class: className,
        children,
        onclick,
        ...rest
    }: Props = $props();

    /**
     * flip the pressed state after the consumer's own click handler
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        onclick?.(event);
        if (event.defaultPrevented || disabled) return;
        pressed = !pressed;
        onPressedChange?.(pressed);
    }
</script>

<button
    bind:this={ref}
    type="button"
    aria-pressed={pressed}
    data-state={pressed ? 'on' : 'off'}
    data-disabled={disabled ? '' : undefined}
    {disabled}
    data-slot="toggle"
    data-variant={variant}
    data-size={size}
    class={['ui-toggle', className]}
    {...rest}
    onclick={handleClick}
>
    {@render children?.()}
</button>
