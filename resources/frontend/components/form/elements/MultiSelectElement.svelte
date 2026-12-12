<!--
@component
MultiSelectElement — a searchable multiple choice on the ui Combobox: the chosen options show as chips in the field,
type to filter the list, pick again (or remove the chip, or Backspace) to drop one. `max` caps the choices: at the cap
the other options are disabled. The value is the chosen options' `value`s (a string array).

```svelte
<MultiSelectElement name="roles" label={t('operator.fields.roles')} options={roleOptions} max={3} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption, ElementProps } from '@/frontend/types/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Combobox, ComboboxChip, ComboboxChips, ComboboxChipsInput, ComboboxContent, ComboboxEmpty, ComboboxItem, ComboboxList } from '@/frontend/components/form/controls/combobox';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        options: ChoiceOption[];
        /** text of the input while nothing is chosen */
        placeholder?: string;
        /** shown when no option matches; defaults to `form.noResults` */
        emptyText?: string;
        /** the most options that may be chosen */
        max?: number;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, options, placeholder, emptyText, max }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<string[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * A chosen value missing from `options` stays chosen, shown by its value, so saving never drops it silently.
     */
    let chipsBox = $state<HTMLDivElement | null>(null);
    const values = $derived(Array.isArray(field.value) ? field.value : []);
    const selected = $derived(values.map((value) => options.find((option) => option.value === value) ?? { value, label: value }));
    const full = $derived(max !== undefined && values.length >= max);

    /**
     * take the chosen options (within `max`) and validate them
     */
    function choose(next: unknown) {
        const chosen = Array.isArray(next) ? next.map((entry) => (entry as ChoiceOption).value) : [];
        if (max !== undefined && chosen.length > max) return;
        field.value = chosen;
        field.blur();
    }

    /**
     * two options are the same choice when their values match
     */
    function sameOption(item: unknown, value: unknown): boolean {
        return (item as ChoiceOption).value === (value as ChoiceOption).value;
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <Combobox
        multiple
        id={field.id}
        items={options}
        bind:value={() => selected, choose}
        itemToStringLabel={(item) => (item as ChoiceOption).label}
        itemToStringValue={(item) => (item as ChoiceOption).value}
        isItemEqualToValue={sameOption}
        disabled={field.disabled}
        autoHighlight
    >
        <ComboboxChips bind:ref={chipsBox} class="form-chips">
            {#each selected as option (option.value)}
                <ComboboxChip>{option.label}</ComboboxChip>
            {/each}
            <ComboboxChipsInput placeholder={values.length ? undefined : placeholder} aria-invalid={field.error ? true : undefined} />
        </ComboboxChips>
        <ComboboxContent anchor={chipsBox}>
            <ComboboxEmpty>{emptyText ?? t('form.noResults')}</ComboboxEmpty>
            <ComboboxList>
                {#snippet children(item)}
                    {@const entry = item as ChoiceOption}
                    <ComboboxItem value={entry} disabled={entry.disabled || (full && !values.includes(entry.value))}>
                        <span class="form-choice-text">
                            {entry.label}
                            {#if entry.description}<span class="form-choice-description">{entry.description}</span>{/if}
                        </span>
                    </ComboboxItem>
                {/snippet}
            </ComboboxList>
        </ComboboxContent>
    </Combobox>
</FormField>
