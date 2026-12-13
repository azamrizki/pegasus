<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { CalendarDay, Modifiers } from '@/frontend/types/components/form/controls/calendar';

    import { Button } from '@/frontend/components/ui/button';

    /**
     * define types
     */
    type Props = Omit<ComponentProps<typeof Button>, 'variant' | 'size' | 'ref'> & {
        day: CalendarDay;
        modifiers: Modifiers;
        ref?: HTMLButtonElement | null;
    };

    /**
     * define props
     */
    let { day, modifiers, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define variable
     *
     * Like react-day-picker, a boolean modifier is printed as "true"/"false" and a missing one is left out.
     */
    const flag = (value: boolean | undefined) => (value === undefined ? undefined : String(value));

    const selectedSingle = $derived(modifiers.selected ? flag(!modifiers.range_start && !modifiers.range_end && !modifiers.range_middle) : undefined);

    /**
     * the focused day takes the DOM focus, so keyboard moves follow the roving focus
     */
    function focusWhenFocused(node: HTMLElement) {
        if (modifiers.focused) node.focus();
    }
</script>

<Button
    bind:ref={() => ref, (node) => (ref = node as HTMLButtonElement | null)}
    variant="ghost"
    size="icon"
    data-day={day.date.toLocaleDateString('en-US')}
    data-selected-single={selectedSingle}
    data-range-start={flag(modifiers.range_start)}
    data-range-end={flag(modifiers.range_end)}
    data-range-middle={flag(modifiers.range_middle)}
    class={['ui-calendar-day-button', 'rdp-day', 'rdp-day_button', className]}
    {...rest}
    {@attach focusWhenFocused}
>
    {@render children?.()}
</Button>
