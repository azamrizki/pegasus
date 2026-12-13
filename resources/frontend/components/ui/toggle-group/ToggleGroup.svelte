<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { Direction } from '@/frontend/components/ui/direction';
    import type { ToggleSize, ToggleVariant } from '@/frontend/components/ui/toggle';
    import type { Orientation } from '@/frontend/lib/core/composables/useRovingFocus.svelte';

    import { useDirection } from '@/frontend/components/ui/direction';
    import { useRovingFocus } from '@/frontend/lib/core/composables/useRovingFocus.svelte';
    import { setToggleGroupContext } from '@/frontend/lib/ui/toggle-group/context';

    /**
     * define types
     *
     * `type="single"` holds one value ('' when nothing is pressed), `type="multiple"` an array.
     * `spacing` is the gap between items in Tailwind spacing units; 0 joins them into one bar.
     */
    interface BaseProps extends Omit<HTMLAttributes<HTMLDivElement>, 'dir'> {
        disabled?: boolean;
        rovingFocus?: boolean;
        loop?: boolean;
        orientation?: Orientation;
        dir?: Direction;
        variant?: ToggleVariant;
        size?: ToggleSize;
        spacing?: number;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    interface SingleProps extends BaseProps {
        type: 'single';
        value?: string;
        defaultValue?: string;
        onValueChange?: (value: string) => void;
    }

    interface MultipleProps extends BaseProps {
        type: 'multiple';
        value?: string[];
        defaultValue?: string[];
        onValueChange?: (value: string[]) => void;
    }

    type Props = SingleProps | MultipleProps;

    /**
     * define props
     */
    let {
        type,
        defaultValue,
        value = $bindable(defaultValue ?? (type === 'multiple' ? [] : '')),
        onValueChange,
        disabled = false,
        rovingFocus = true,
        loop = true,
        orientation,
        dir,
        variant,
        size,
        spacing = 0,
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
    const pressedValues = $derived(Array.isArray(value) ? value : value ? [value] : []);

    /**
     * define injection
     */
    setToggleGroupContext({
        get type() {
            return type;
        },
        get disabled() {
            return disabled;
        },
        get rovingFocus() {
            return rovingFocus;
        },
        get variant() {
            return variant;
        },
        get size() {
            return size;
        },
        get spacing() {
            return spacing;
        },
        group,
        isPressed: (item) => pressedValues.includes(item),
        activate: (item) => setValue(type === 'multiple' ? [...pressedValues, item] : item),
        deactivate: (item) => setValue(type === 'multiple' ? pressedValues.filter((pressed) => pressed !== item) : ''),
    });

    /**
     * set the value and notify the caller
     */
    function setValue(next: string | string[]) {
        value = next;
        (onValueChange as ((value: string | string[]) => void) | undefined)?.(next);
    }

    /**
     * run the roving-focus root handlers after the consumer's own
     */
    function handleMousedown(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onmousedown?.(event);
        if (rovingFocus && !event.defaultPrevented) group.onmousedown();
    }

    /**
     * forward keyboard focus on the group to the pressed (or last focused, or first) item
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onfocus?.(event);
        if (rovingFocus && !event.defaultPrevented) group.onfocus(event);
    }

    /**
     * the group becomes a tab stop again once focus leaves it
     */
    function handleBlur(event: FocusEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onblur?.(event);
        if (rovingFocus && !event.defaultPrevented) group.onblur();
    }
</script>

<div
    bind:this={ref}
    role="group"
    dir={resolvedDir}
    {...rovingFocus ? group.rootProps : {}}
    style:outline={rovingFocus ? 'none' : undefined}
    data-slot="toggle-group"
    data-variant={variant}
    data-size={size}
    data-spacing={spacing}
    style:--gap={spacing}
    class={['ui-toggle-group', 'group/toggle-group', className]}
    {...rest}
    onmousedown={handleMousedown}
    onfocus={handleFocus}
    onblur={handleBlur}
>
    {@render children?.()}
</div>
