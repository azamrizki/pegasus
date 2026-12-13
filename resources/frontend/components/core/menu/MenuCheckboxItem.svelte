<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { CheckedState } from '@/frontend/lib/core/composables/useMenu.svelte';

    import { getCheckedState } from '@/frontend/lib/core/composables/useMenu.svelte';

    import MenuItem from './MenuItem.svelte';
    import { setMenuItemIndicatorContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuCheckboxItem. `checked` is bindable; selecting the item toggles it and calls
     * `onCheckedChange` (indeterminate becomes checked).
     */
    type Props = ComponentProps<typeof MenuItem> & {
        checked?: CheckedState;
        onCheckedChange?: (checked: boolean) => void;
    };

    /**
     * define props
     */
    let { checked = $bindable(false), onCheckedChange, onSelect, ref = $bindable(null), ...rest }: Props = $props();

    /**
     * define injection
     */
    setMenuItemIndicatorContext({
        get checked() {
            return checked;
        },
    });

    /**
     * the consumer's onSelect runs first; the toggle happens even when it prevented the close
     */
    function handleSelect(event: Event) {
        onSelect?.(event);
        const next = checked === 'indeterminate' ? true : !checked;
        checked = next;
        onCheckedChange?.(next);
    }
</script>

<MenuItem
    bind:ref
    role="menuitemcheckbox"
    aria-checked={checked === 'indeterminate' ? 'mixed' : checked}
    {...rest}
    data-state={getCheckedState(checked)}
    onSelect={handleSelect}
/>
