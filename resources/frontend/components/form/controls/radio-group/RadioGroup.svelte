<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { Direction } from '@/frontend/components/ui/direction';
    import type { Orientation } from '@/frontend/lib/core/composables/useRovingFocus.svelte';

    import { useDirection } from '@/frontend/components/ui/direction';
    import { useRovingFocus } from '@/frontend/lib/core/composables/useRovingFocus.svelte';
    import { setRadioGroupContext } from '@/frontend/lib/form/controls/radio-group/context';

    /**
     * define types
     *
     * `name` and `required` go to the hidden radio inputs, which is what a <form> submits.
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'dir'> {
        value?: string;
        defaultValue?: string;
        onValueChange?: (value: string) => void;
        disabled?: boolean;
        required?: boolean;
        name?: string;
        orientation?: Orientation;
        dir?: Direction;
        loop?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultValue,
        value = $bindable(defaultValue),
        onValueChange,
        disabled = false,
        required = false,
        name,
        orientation,
        dir,
        loop = true,
        ref = $bindable(null),
        class: className,
        children,
        onmousedown,
        onfocus,
        onblur,
        ...rest
    }: Props = $props();

    /**
     * define initialization
     */
    const direction = useDirection();
    const group = useRovingFocus({ orientation: () => orientation, dir: () => resolvedDir, loop: () => loop });

    /**
     * define variable
     */
    const resolvedDir = $derived(dir ?? direction.current);

    /**
     * define injection
     */
    setRadioGroupContext({
        get value() {
            return value;
        },
        get name() {
            return name;
        },
        get required() {
            return required;
        },
        get disabled() {
            return disabled;
        },
        group,
        select: (item) => {
            if (item === value) return;
            value = item;
            onValueChange?.(item);
        },
    });

    /**
     * run the roving-focus root handlers after the consumer's own
     */
    function handleMousedown(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onmousedown?.(event);
        if (!event.defaultPrevented) group.onmousedown();
    }

    /**
     * forward keyboard focus on the group to the checked (or last focused, or first) radio
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onfocus?.(event);
        if (!event.defaultPrevented) group.onfocus(event);
    }

    /**
     * the group becomes a tab stop again once focus leaves it
     */
    function handleBlur(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onblur?.(event);
        if (!event.defaultPrevented) group.onblur();
    }
</script>

<div
    bind:this={ref}
    role="radiogroup"
    aria-required={required}
    aria-orientation={orientation}
    data-disabled={disabled ? '' : undefined}
    dir={resolvedDir}
    {...group.rootProps}
    style:outline="none"
    data-slot="radio-group"
    class={['ui-radio-group', className]}
    {...rest}
    onmousedown={handleMousedown}
    onfocus={handleFocus}
    onblur={handleBlur}
>
    {@render children?.()}
</div>
