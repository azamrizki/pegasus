<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { Direction } from '@/frontend/components/ui/direction';

    import { useDirection } from '@/frontend/components/ui/direction';
    import { useRovingFocus } from '@/frontend/lib/core/composables/useRovingFocus.svelte';

    import { setMenubarContext } from '@/frontend/lib/ui/menubar/context';

    /**
     * define types
     *
     * Radix's Menubar: a horizontal roving focus group of triggers; `value` (bindable) is the open menu.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        value?: string;
        defaultValue?: string;
        onValueChange?: (value: string) => void;
        loop?: boolean;
        dir?: Direction;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultValue = '',
        value = $bindable(defaultValue),
        onValueChange,
        loop = true,
        dir,
        ref = $bindable(null),
        class: className,
        onmousedown,
        onfocus,
        onblur,
        children,
        ...rest
    }: Props = $props();

    /**
     * define initialization
     */
    const direction = useDirection();
    const group = useRovingFocus({
        orientation: () => 'horizontal',
        dir: () => dir ?? direction.current,
        loop: () => loop,
    });

    /**
     * controllable value, like Radix's useControllableState
     */
    function setValue(next: string) {
        if (next === value) return;
        value = next;
        onValueChange?.(next);
    }

    /**
     * define injection
     */
    setMenubarContext({
        get value() {
            return value;
        },
        get dir() {
            return dir ?? direction.current;
        },
        get loop() {
            return loop;
        },
        group,
        onMenuOpen: (next) => {
            setValue(next);
            group.currentTabStopId = next;
        },
        onMenuClose: () => setValue(''),
        onMenuToggle: (next) => {
            setValue(value ? '' : next);
            group.currentTabStopId = next;
        },
    });
</script>

<div
    bind:this={ref}
    role="menubar"
    data-slot="menubar"
    class={['ui-menubar', className]}
    {...rest}
    {...group.rootProps}
    style:outline="none"
    onmousedown={(event) => {
        onmousedown?.(event);
        group.onmousedown();
    }}
    onfocus={(event) => {
        onfocus?.(event);
        group.onfocus(event);
    }}
    onblur={(event) => {
        onblur?.(event);
        group.onblur();
    }}
>
    {@render children?.()}
</div>
