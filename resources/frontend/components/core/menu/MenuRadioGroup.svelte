<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { setMenuRadioGroupContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuRadioGroup: a role=group whose `value` (bindable) is the checked radio item.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        value?: string;
        onValueChange?: (value: string) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { value = $bindable(), onValueChange, ref = $bindable(null), children, ...rest }: Props = $props();

    /**
     * define injection
     */
    setMenuRadioGroupContext({
        get value() {
            return value;
        },
        onValueChange: (next) => {
            value = next;
            onValueChange?.(next);
        },
    });
</script>

<div bind:this={ref} role="group" {...rest}>
    {@render children?.()}
</div>
