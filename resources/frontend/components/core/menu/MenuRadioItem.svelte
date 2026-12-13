<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { getCheckedState } from '@/frontend/lib/core/composables/useMenu.svelte';

    import MenuItem from './MenuItem.svelte';
    import { getMenuRadioGroupContext, hasMenuRadioGroupContext, setMenuItemIndicatorContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuRadioItem: checked when its value is the radio group's value; selecting it sets that value.
     */
    type Props = ComponentProps<typeof MenuItem> & {
        value: string;
    };

    /**
     * define props
     */
    let { value, onSelect, ref = $bindable(null), ...rest }: Props = $props();

    /**
     * define injection
     */
    const group = hasMenuRadioGroupContext()
        ? getMenuRadioGroupContext()
        : { value: undefined, onValueChange: () => {} };
    const checked = $derived(value === group.value);

    setMenuItemIndicatorContext({
        get checked() {
            return checked;
        },
    });

    /**
     * the consumer's onSelect runs first; the value changes even when it prevented the close
     */
    function handleSelect(event: Event) {
        onSelect?.(event);
        group.onValueChange(value);
    }
</script>

<MenuItem bind:ref role="menuitemradio" aria-checked={checked} {...rest} data-state={getCheckedState(checked)} onSelect={handleSelect} />
