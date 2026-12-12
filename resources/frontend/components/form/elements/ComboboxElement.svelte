<!--
@component
ComboboxElement — a searchable single choice on the ui Combobox: type to filter the options, pick one. Options with a
`group` are listed under that heading; `clearable` adds a clear button. The value is the chosen option's `value`
(a string), `''` when none.

```svelte
<ComboboxElement name="city_id" label={t('shop.fields.city')} clearable options={[
    { value: '1', label: 'Jakarta', group: 'Java' },
    { value: '2', label: 'Medan', group: 'Sumatra' },
]} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption, ElementProps } from '@/frontend/types/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Combobox, ComboboxCollection, ComboboxContent, ComboboxEmpty, ComboboxGroup, ComboboxInput, ComboboxItem, ComboboxLabel, ComboboxList } from '@/frontend/components/form/controls/combobox';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface OptionGroup {
        label: string;
        items: ChoiceOption[];
    }

    interface Props extends ElementProps {
        options: ChoiceOption[];
        /** text of the empty input */
        placeholder?: string;
        /** shown when no option matches; defaults to `form.noResults` */
        emptyText?: string;
        /** show a button that clears the choice */
        clearable?: boolean;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, options, placeholder, emptyText, clearable = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * `typed` is the input text together with the value it was typed against: once the value changes from outside
     * (a form reset), the input shows the new option's label again.
     */
    let typed = $state<{ text: string; value: string } | null>(null);
    const current = $derived(field.value ?? '');
    const selected = $derived(options.find((option) => option.value === current) ?? null);
    const grouped = $derived(options.some((option) => option.group));
    const items = $derived(grouped ? groupOptions(options) : options);

    /**
     * the options under their group headings, in the order the groups first appear (ungrouped ones under no heading)
     */
    function groupOptions(list: ChoiceOption[]): OptionGroup[] {
        const groups = new Map<string, ChoiceOption[]>();
        for (const option of list) {
            const key = option.group ?? '';
            groups.set(key, [...(groups.get(key) ?? []), option]);
        }
        return [...groups].map(([heading, entries]) => ({ label: heading, items: entries }));
    }

    /**
     * take the chosen option (or none) and validate it
     */
    function choose(next: unknown) {
        field.value = (next as ChoiceOption | null)?.value ?? '';
        field.blur();
    }

    /**
     * the input text: what was typed for the current value, else the chosen option's label
     */
    function inputText(): string {
        return typed && typed.value === current ? typed.text : (selected?.label ?? '');
    }

    /**
     * two options are the same choice when their values match
     */
    function sameOption(item: unknown, value: unknown): boolean {
        return (item as ChoiceOption).value === (value as ChoiceOption).value;
    }
</script>

{#snippet option(entry: ChoiceOption)}
    <ComboboxItem value={entry} disabled={entry.disabled}>
        <span class="form-choice-text">
            {entry.label}
            {#if entry.description}<span class="form-choice-description">{entry.description}</span>{/if}
        </span>
    </ComboboxItem>
{/snippet}

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <Combobox
        id={field.id}
        {items}
        bind:value={() => selected, choose}
        bind:inputValue={inputText, (text) => (typed = { text, value: current })}
        itemToStringLabel={(item) => (item as ChoiceOption).label}
        itemToStringValue={(item) => (item as ChoiceOption).value}
        isItemEqualToValue={sameOption}
        disabled={field.disabled}
        autoHighlight
    >
        <ComboboxInput class="form-combobox" {placeholder} showClear={clearable} disabled={field.disabled} aria-invalid={field.error ? true : undefined} />
        <ComboboxContent>
            <ComboboxEmpty>{emptyText ?? t('form.noResults')}</ComboboxEmpty>
            <ComboboxList>
                {#snippet children(item)}
                    {#if grouped}
                        {@const group = item as OptionGroup}
                        <ComboboxGroup items={group.items}>
                            {#if group.label}<ComboboxLabel>{group.label}</ComboboxLabel>{/if}
                            <ComboboxCollection>
                                {#snippet children(entry)}
                                    {@render option(entry as ChoiceOption)}
                                {/snippet}
                            </ComboboxCollection>
                        </ComboboxGroup>
                    {:else}
                        {@render option(item as ChoiceOption)}
                    {/if}
                {/snippet}
            </ComboboxList>
        </ComboboxContent>
    </Combobox>
</FormField>
