<!--
@component
CardRadioElement — one choice out of a few, each option a selectable card with an optional icon, badge and description
(plans, delivery methods, themes). The value is the chosen option's `value`, `''` while nothing is chosen. Radio group
semantics: Tab enters the group, the arrow keys move and choose. `itemColumns` (1-4) sets the cards per row on md+.
An option's `icon` is a registered icon name (`tabler:rocket`); an unknown name shows none.

```svelte
<CardRadioElement name="plan" label={t('billing.fields.plan')} options={plans} itemColumns={3} required />
<!-- plans = [{ value: 'pro', label: 'Pro', description: '10 seats', icon: 'tabler:rocket', badge: 'Popular' }] -->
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

    import { RadioGroup, RadioGroupItem } from '@/frontend/components/form/controls/radio-group';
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
    }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | number | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const current = $derived(field.value === null || field.value === undefined ? '' : String(field.value));

    /**
     * take the chosen value and validate it now: a radio group has no blur to wait for
     */
    function change(next: string) {
        field.value = next;
        field.blur();
    }
</script>

<FormField {label} {description} {info} error={field.error} {columns} {horizontal} {required} {showIf} class={className}>
    <RadioGroup
        id={field.id}
        value={current}
        onValueChange={change}
        name={field.name}
        disabled={field.disabled}
        orientation={itemColumns === 1 ? 'vertical' : undefined}
        aria-label={label}
        aria-invalid={field.error ? true : undefined}
        class="form-cards"
        data-columns={itemColumns}
    >
        {#each options as option (option.value)}
            {@const optionId = `${field.id}-${toIdFragment(option.value)}`}
            <label for={optionId} class="form-card" data-disabled={field.disabled || option.disabled ? '' : undefined}>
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
                <RadioGroupItem id={optionId} value={option.value} disabled={option.disabled} class="form-card-control" aria-invalid={field.error ? true : undefined} />
            </label>
        {/each}
    </RadioGroup>
</FormField>
