<!--
@component
CardCheckboxElement — several choices out of a few, each option a selectable card with an optional icon, badge and
description (features, add-ons, channels). The value is the array of the checked options' values, in the order they
were checked. `itemColumns` (1-4) sets the cards per row on md+. `max` disables the unchecked cards once that many are
checked; `min` keeps the last checked cards from being unchecked once that many are checked (the server still
validates both). An option's `icon` is a registered icon name (`tabler:mail`); an unknown name shows none.

```svelte
<CardCheckboxElement name="channels" label={t('notification.fields.channels')} options={channels} itemColumns={2} max={2} />
<!-- channels = [{ value: 'mail', label: 'Email', description: 'Daily digest', icon: 'tabler:mail', badge: 'Beta' }] -->
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { CardOption, ElementProps } from '@/frontend/types/components/form';

    import { toIconName } from '@/frontend/utils/icon';
    import { toIdFragment } from '@/frontend/lib/form/core/path';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Checkbox } from '@/frontend/components/form/controls/checkbox';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Icon } from '@/frontend/components/ui/icon';
    import { icons } from '@/frontend/lib/ui/icon/icons';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */

    interface Props extends ElementProps {
        options: CardOption[];
        /** cards per row on md+ */
        itemColumns?: 1 | 2 | 3 | 4;
        /** the checked cards cannot go below this count once reached */
        min?: number;
        /** the unchecked cards are disabled once this many are checked */
        max?: number;
    }

    /**
     * define props
     */
    let {
        name,
        label,
        description,
        info,
        columns,
        horizontal,
        required,
        disabled = false,
        showIf,
        class: className,
        options,
        itemColumns = 3,
        min,
        max,
    }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const selected = $derived(Array.isArray(field.value) ? field.value : []);
    const full = $derived(max !== undefined && selected.length >= max);
    const atMin = $derived(min !== undefined && selected.length <= min);

    /**
     * whether a card cannot be toggled now: disabled itself, or held by `min` / `max` (only a card held by `max`
     * dims: one held by `min` stays checked and readable)
     */
    function locked(option: CardOption): boolean {
        if (field.disabled || option.disabled) return true;
        const checked = selected.includes(option.value);
        return checked ? atMin : full;
    }

    /**
     * check or uncheck one option and validate the list now: checkboxes have no blur to wait for
     */
    function toggle(value: string, checked: boolean) {
        const others = selected.filter((item) => item !== value);
        field.value = checked ? [...others, value] : others;
        field.blur();
    }
</script>

<FormField {label} {description} {info} error={field.error} {columns} {horizontal} {required} {showIf} class={className}>
    <div id={field.id} role="group" aria-label={label} class="form-cards" data-columns={itemColumns}>
        {#each options as option (option.value)}
            {@const optionId = `${field.id}-${toIdFragment(option.value)}`}
            {@const checked = selected.includes(option.value)}
            <label for={optionId} class="form-card" data-disabled={field.disabled || option.disabled || (!checked && full) ? '' : undefined}>
                {#if option.icon && option.icon in icons}
                    <span class="form-card-icon"><Icon name={toIconName(option.icon)} /></span>
                {/if}
                <span class="form-card-text">
                    <span class="form-card-title">
                        <span class="form-card-label">{option.label}</span>
                        {#if option.badge}<Badge variant="secondary" class="form-card-badge">{option.badge}</Badge>{/if}
                    </span>
                    {#if option.description}<span class="form-card-description">{option.description}</span>{/if}
                </span>
                <Checkbox
                    id={optionId}
                    value={option.value}
                    {checked}
                    onCheckedChange={(next) => toggle(option.value, next === true)}
                    disabled={locked(option)}
                    class="form-card-control"
                    aria-invalid={field.error ? true : undefined}
                />
            </label>
        {/each}
    </div>
</FormField>
